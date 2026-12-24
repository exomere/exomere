<?php

namespace Tests\Feature;

use App\Services\OnPlatPayment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class OnPlatPaymentTest extends TestCase
{
    private const TOKEN = '0123456789abcdef0123456789abcdef';

    private const CARD = [
        'amount' => '15,000', 'number' => '4111-1111-1111-1111',
        'expiry' => '2912', 'dob' => '900101', 'pin' => '01',
        'installment' => '03', 'name' => 'Test', 'phone' => '010-0000-1234',
        'product' => 'Product', 'company' => 'Card',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'onplat_test', 'database.connections.onplat_test' => [
            'driver' => 'sqlite', 'database' => ':memory:',
        ], 'services.onplat' => ['secret' => 'shared', 'directors' => []]]);
        (require database_path('migrations/2026_12_23_000001_create_onplat_payments_table.php'))->up();
        Http::preventStrayRequests();
        request()->server->set('REMOTE_ADDR', '203.0.113.10');
        session(['director_code' => '123']);
    }

    private function approved($request, array $changes = [])
    {
        return Http::response($changes + [
            'resultCd' => '0000', 'trackId' => $request['trackId'], 'amount' => 15000,
            'trxType' => 'authorize', 'trxId' => 'TRX1', 'authCd' => '12345678',
            'trxDate' => '20261027120000', 'issuer' => 'Test Card',
        ]);
    }

    public function test_shared_account_reserves_once_and_masks_card(): void
    {
        Http::fake(function ($request) {
            $this->assertDatabaseHas('onplat_payments', ['track_id' => $request['trackId'], 'status' => 'pending']);
            $this->assertSame('https://api.onplat.kr/api/v1/payment/authorize', $request->url());
            $this->assertTrue($request->hasHeader('Authorization', 'shared'));
            $this->assertSame(15000, $request['amount']);
            $this->assertSame('4111111111111111', $request['number']);
            $this->assertSame('01', $request['pin']);
            $this->assertSame('01000001234', $request['customer']['phoneNo']);
            $this->assertSame('203.0.113.10', $request['remoteIp']);

            return $this->approved($request);
        });
        $service = new OnPlatPayment;
        $card = $service->authorize(self::TOKEN, 0, 7, self::CARD);
        $this->assertSame('****-****-****-1111', $card['card_number']);
        $this->assertArrayNotHasKey('card_password', $card);
        $service->attach([$card['track_id']], 9);
        $this->assertDatabaseHas('onplat_payments', ['order_id' => 9, 'account' => 'EXOMERE', 'status' => 'approved']);
        $this->assertArrayHasKey('error', $service->authorize(self::TOKEN, 0, 7, self::CARD));
        Http::assertSentCount(1);
    }

    public function test_director_override_and_inquiry_without_reauthorization(): void
    {
        config(['services.onplat.directors' => ['123' => 'separate']]);
        Http::fake(function ($request) {
            $this->assertTrue($request->hasHeader('Authorization', 'separate'));
            if (str_ends_with($request->url(), '/authorize')) {
                return Http::response(['resultCd' => 'P005']);
            }
            $this->assertStringEndsWith('/inquiry', $request->url());
            $this->assertSame(['trxDay', 'trackId'], array_keys($request->data()));

            return $this->approved($request);
        });
        $card = (new OnPlatPayment)->authorize(self::TOKEN, 0, 7, self::CARD);
        $this->assertSame('12345678', $card['card_approval_number']);
        $this->assertDatabaseHas('onplat_payments', ['account' => 'director-123', 'status' => 'approved']);
        Http::assertSentCount(2);
    }

    public function test_decline_mismatch_and_unknown_are_never_approved(): void
    {
        Http::fakeSequence()->push(['resultCd' => 'P002'])
            ->push(['resultCd' => '0000', 'trackId' => 'another'])
            ->pushStatus(503)->push(['resultCd' => 'P011']);
        foreach ([0, 1, 2] as $i) {
            $this->assertArrayHasKey('error', (new OnPlatPayment)->authorize(self::TOKEN, $i, 7, self::CARD));
        }
        $this->assertSame(2, DB::table('onplat_payments')->where('status', 'pending')->count());
        $this->assertDatabaseHas('onplat_payments', ['status' => 'declined']);
        Http::assertSentCount(4);
    }

    public function test_invalid_amount_and_missing_key_do_not_send(): void
    {
        Http::fake();
        $service = new OnPlatPayment;
        $this->assertArrayHasKey('error', $service->authorize(self::TOKEN, 0, 7, ['amount' => '999'] + self::CARD));
        config(['services.onplat.directors' => ['123' => '']]);
        $this->assertArrayHasKey('error', $service->authorize(self::TOKEN, 0, 7, self::CARD));
        Http::assertNothingSent();
    }

    public function test_minimum_message_only_for_amounts_below_minimum(): void
    {
        Http::fake(fn ($request) => $this->approved($request, ['amount' => 1000]));
        $service = new OnPlatPayment;
        $error = $service->authorize(self::TOKEN, 0, 7, ['amount' => '999'] + self::CARD);
        $this->assertStringContainsString('1,000원', $error['error']);
        foreach (['dob' => '123', 'number' => '12', 'pin' => '9', 'phone' => '', 'name' => '', 'installment' => 'x'] as $field => $invalid) {
            $error = $service->authorize(self::TOKEN, 0, 7, ['amount' => '4,500', $field => $invalid] + self::CARD);
            $this->assertStringNotContainsString('1,000원', $error['error']);
        }
        Http::assertNothingSent();
        $this->assertArrayHasKey('track_id', $service->authorize(self::TOKEN, 0, 7, ['amount' => '1000'] + self::CARD));
        Http::assertSentCount(1);
    }

    public static function storefrontOrders(): array
    {
        return [
            'different checkout number' => [500, 4500, '010-0000-1234', '010 1234-5678', '01012345678'],
            'missing member number' => [500, 4500, null, '010-1234-5678', '01012345678'],
            'blank checkout number' => [500, 4500, '010 0000-1234', '   ', '01000001234'],
            'missing checkout number' => [11000, 15000, '01000001234', null, '01000001234'],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('storefrontOrders')]
    public function test_storefront_checks_total_and_saves_only_masked_payment(
        int $price, int $total, ?string $memberPhone, ?string $checkoutPhone, string $expectedPhone
    ): void {
        app()->setLocale('ko');
        DB::statement('CREATE TABLE ex_members (id INTEGER, phone TEXT, member_position TEXT, name TEXT, member_id TEXT)');
        DB::statement("INSERT INTO ex_members VALUES (7, ?, '회원', 'Test', 'member')", [$memberPhone]);
        DB::statement('CREATE TABLE ex_items (id INTEGER, name TEXT, mem_price INTEGER)');
        DB::statement("INSERT INTO ex_items VALUES (1, 'Product', $price)");
        DB::statement('CREATE TABLE ex_cart (member_seq INTEGER, pd_seq INTEGER)');
        DB::statement('INSERT INTO ex_cart VALUES (7, 1)');
        DB::statement('CREATE TABLE ex_center (id INTEGER)');
        DB::statement('CREATE TABLE ex_orders (id INTEGER PRIMARY KEY, order_code, member_seq, member_id,
            member_name, recommend_seq, recommend_id, recommend_name, order_type, center_seq, center_name,
            receipt_method, delivery_name, delivery_phone, zipcode, address, address_detail, remark,
            total_amount, total_pv, remaining_amount, payment_amount, delivery_amount, point_payment,
            card_payment, account_payment, is_approval, item_info, card_info, account_info, order_date,
            site_code, reg_name, created_at, updated_at)');
        Http::fake(fn ($request) => $this->approved($request, ['amount' => $total]));
        session(['member_seq' => 7]);
        request()->setLaravelSession(session()->driver());
        request()->merge([
            'pd_id' => [1], 'pd_qty' => [1], 'payment_type' => 'card', 'payment_token' => self::TOKEN,
            'total_price' => '1000', 'card_number' => self::CARD['number'], 'card_password' => '01',
            'card_name' => 'Test', 'card_month' => '3', 'card_year' => '29', 'user_brith' => '900101',
        ]);
        $controller = new \App\Http\Controllers\FO\OrderController;
        $this->assertSame('pages.mypage.order_fail', $controller->doPayment(request())->name());
        Http::assertNothingSent();
        $this->assertDatabaseCount('ex_cart', 1);
        request()->merge(['total_price' => (string) $total, 'card_month' => null]);
        $failure = $controller->doPayment(request());
        $this->assertSame('pages.mypage.order_fail', $failure->name());
        $this->assertStringContainsString('유효기간', $failure->getData()['msg']);
        $this->assertStringNotContainsString('1,000원', $failure->getData()['msg']);
        Http::assertNothingSent();
        $this->assertDatabaseCount('onplat_payments', 0);
        request()->merge(['card_month' => '3', 'user_phone' => $memberPhone === null ? '' : 'invalid']);
        $failure = $controller->doPayment(request());
        $this->assertSame('pages.mypage.order_fail', $failure->name());
        $this->assertStringContainsString('전화번호', $failure->getData()['msg']);
        Http::assertNothingSent();
        $this->assertDatabaseCount('onplat_payments', 0);

        request()->merge(['user_phone' => $checkoutPhone]);
        $response = $controller->doPayment(request());
        $this->assertSame(route('user.order_complete'), $response->getTargetUrl());
        $this->assertDatabaseHas('onplat_payments', ['order_id' => 1, 'amount' => $total]);
        $this->assertDatabaseCount('ex_cart', 0);
        $card = json_decode(DB::table('ex_orders')->value('card_info'), true)[0];
        $this->assertSame('****-****-****-1111', $card['card_number']);
        $this->assertArrayNotHasKey('card_password', $card);
        Http::assertSent(fn ($request) => $request['expiry'] === '2903' && $request['amount'] === $total
            && $request['customer']['phoneNo'] === $expectedPhone);
        $this->assertSame($memberPhone, DB::table('ex_members')->where('id', 7)->value('phone'));
    }

    public static function erpPhones(): array
    {
        return [
            'delivery phone takes priority' => ['010 1234-5678', '010-0000-1234', '01012345678'],
            'no member phone' => ['010-1234-5678', null, '01012345678'],
            'blank delivery phone' => ['  ', '010 0000-1234', '01000001234'],
            'both blank' => [null, null, null],
            'invalid delivery phone' => ['invalid', '010-0000-1234', null],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('erpPhones')]
    public function test_erp_order_uses_delivery_phone_then_member_phone(
        ?string $deliveryPhone, ?string $memberPhone, ?string $expectedPhone
    ): void {
        Http::fake(fn ($request) => $this->approved($request, ['amount' => 4500]));
        $response = $this->post(route('erp-order.save'), $this->erpOrder($deliveryPhone, $memberPhone));
        if ($expectedPhone === null) {
            $response->assertViewIs('pages.erp.order.order_fail')->assertSee('전화번호');
            Http::assertNothingSent();
            $this->assertDatabaseCount('onplat_payments', 0);
            $this->assertDatabaseCount('ex_orders', 0);

            return;
        }
        $response->assertRedirect(route('erp-order-layouts-order-list'));
        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => $request['customer']['phoneNo'] === $expectedPhone);
        $this->assertDatabaseHas('onplat_payments', ['order_id' => 1, 'amount' => 4500, 'status' => 'approved']);
        $this->assertSame($memberPhone, DB::table('ex_members')->value('phone'));
    }

    private function erpOrder(?string $deliveryPhone = '01012345678', ?string $memberPhone = null): array
    {
        DB::statement('CREATE TABLE ex_notices (id INTEGER, nation TEXT, deleted_at TEXT)');
        DB::statement('CREATE TABLE ex_members (id INTEGER, resident_number TEXT, phone TEXT)');
        DB::statement("INSERT INTO ex_members VALUES (7, '900101', ?)", [$memberPhone]);
        DB::statement('CREATE TABLE ex_center (id INTEGER)');
        DB::statement('CREATE TABLE ex_orders (id INTEGER PRIMARY KEY, member_seq, member_id,
            member_name, recommend_seq, recommend_id, recommend_name, order_type, center_seq, center_name,
            receipt_method, delivery_name, delivery_phone, zipcode, address, address_detail, remark,
            total_amount, total_pv, remaining_amount, payment_amount, delivery_amount,
            point_payment, cash_payment, card_payment, account_payment, is_approval, item_info, card_info,
            account_info, order_date, nation, site_code, reg_name, created_at, updated_at)');
        DB::statement('CREATE TABLE ex_item_stock (id INTEGER PRIMARY KEY, item_seq, stock)');
        $this->actingAs(new \App\Models\ExMember(['id' => 1]));

        return [
            'member_seq' => 7, 'member_info' => 'member | Test', 'delivery_phone' => $deliveryPhone,
            'payment_token' => self::TOKEN, 'pd_seq' => [1], 'pd_qty' => [1], 'pd_price' => [4500],
            'pd_name' => ['Product'], 'pd_pv' => [0], 'card_company' => ['Card'],
            'card_number' => [self::CARD['number']], 'card_password' => ['01'], 'card_year_month' => ['2912'],
            'card_payment_price' => ['4,500'], 'card_approval_name' => ['Test'], 'card_month_plan' => ['0'],
            'total_amount' => '4,500', 'payment_amount' => '4,500', 'card_payment' => '4,500',
            'point_payment' => '0', 'remaining_amount' => '0', 'delivery_amount' => '0',
            'cash_payment' => '0', 'account_payment' => '0',
        ];
    }

    public static function cardIdentities(): array
    {
        return [
            ['personal', '010203', '010203'],
            ['business', '123-45-67890', '1234567890'],
            ['member', '', '900101'],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('cardIdentities')]
    public function test_erp_saves_encrypted_identity_for_approved_card_only(string $kind, string $input, string $expected): void
    {
        $order = $this->erpOrder();
        $order['card_identity_type'] = [$kind];
        $order['card_identity'] = [$input];
        if ($kind === 'business') {
            $order['card_password'] = [''];
        }
        Http::fake(fn ($request) => $this->approved($request, ['amount' => 4500]));
        $this->post(route('erp-order.save'), $order)->assertRedirect(route('erp-order-layouts-order-list'));
        Http::assertSent(fn ($request) => $request['dob'] === $expected && ($kind !== 'business' || ! isset($request['pin'])));
        $saved = json_decode(DB::table('ex_orders')->value('card_info'), true)[0];
        $this->assertSame($kind, $saved['card_identity_type']);
        $this->assertSame($expected, \Illuminate\Support\Facades\Crypt::decryptString($saved['card_identity_encrypted']));
        $this->assertArrayNotHasKey('card_identity', $saved);
        $this->assertArrayNotHasKey('card_password', $saved);
        $this->assertSame('900101', DB::table('ex_members')->value('resident_number'));
        $label = match ($kind) {
            'business' => '법인 ********90',
            'personal' => '개인 ****03',
            'member' => '회원 ****01',
        };
        $this->view('pages.erp.order.register', [
            'card_info' => [(object) $saved], 'card_compnay' => [], 'item_array' => [], 'center_array' => [],
        ])->assertSee($label)->assertDontSee($saved['card_identity_encrypted'])->assertDontSee($expected);

        $order['order_seq'] = 1;
        $order['existing_card'] = ['0'];
        $order['card_identity'] = ['999999'];
        $this->post(route('erp-order.save'), $order)->assertRedirect();
        Http::assertSentCount(1);
        $this->assertSame($saved, json_decode(DB::table('ex_orders')->value('card_info'), true)[0]);
    }

    public function test_invalid_second_identity_stops_before_any_charge(): void
    {
        $order = $this->erpOrder();
        $order['card_company'][] = 'Card';
        $order['card_identity_type'] = ['member', 'business'];
        $order['card_identity'] = ['', '123456'];
        Http::fake();
        $this->post(route('erp-order.save'), $order)->assertSee('사업자등록번호');
        Http::assertNothingSent();
        $this->assertDatabaseCount('ex_orders', 0);
    }

    public function test_decline_displays_actionable_reason_without_echoing_pg_data(): void
    {
        $order = $this->erpOrder();
        Http::fake(fn () => Http::response(['resultCd' => '2044', 'resultMsg' => '승인실패', 'description' => '주민번호 / 사업자번호 오류 900101 <script>']));
        $this->post(route('erp-order.save'), $order)->assertSee('2044')->assertSee('생년월일')->assertSee('사업자등록번호')->assertDontSee('900101');
        $this->assertDatabaseCount('ex_orders', 0);
    }

    public function test_erp_warns_about_prior_approval_on_partial_failure(): void
    {
        DB::statement('CREATE TABLE ex_members (id INTEGER, resident_number TEXT)');
        DB::statement("INSERT INTO ex_members VALUES (7, '900101')");
        DB::statement('CREATE TABLE ex_center (id INTEGER)');
        request()->merge([
            'member_seq' => 7, 'delivery_phone' => '01000001234', 'payment_token' => self::TOKEN,
            'pd_seq' => [1], 'pd_qty' => [1], 'pd_price' => [30000], 'pd_name' => ['Product'], 'pd_pv' => [0],
            'card_company' => ['Card', 'Card'], 'existing_card' => [null, null],
            'card_number' => [self::CARD['number'], self::CARD['number']],
            'card_password' => ['01', '02'], 'card_year_month' => ['2912', '2912'],
            'card_payment_price' => ['15,000', '15,000'], 'card_approval_name' => ['Test', 'Test'],
        ]);
        Http::fake(fn ($request) => $request['pin'] === '01'
            ? $this->approved($request) : Http::response(['resultCd' => 'P004']));
        $view = (new \App\Http\Controllers\Admin\ErpOrderController)->orderSave(request());
        $this->assertSame('pages.erp.order.order_fail', $view->name());
        $this->assertStringContainsString('이미 승인', $view->getData()['msg']);
        $this->assertDatabaseHas('onplat_payments', ['status' => 'approved', 'order_id' => null]);
        $this->assertDatabaseHas('onplat_payments', ['status' => 'declined']);
        Http::assertSentCount(2);
    }

    public function test_amount_mismatch_and_timeout_stay_pending(): void
    {
        Http::fake(function ($request) {
            if (str_ends_with($request->url(), '/inquiry')) {
                return Http::response(['resultCd' => 'P011']);
            }
            if ($request['pin'] === '02') {
                throw new \Illuminate\Http\Client\ConnectionException('timeout');
            }

            return $this->approved($request, ['amount' => 1000]);
        });
        foreach (['01', '02'] as $i => $pin) {
            $result = (new OnPlatPayment)->authorize(self::TOKEN, $i, 7, ['pin' => $pin] + self::CARD);
            $this->assertStringContainsString('다시 결제하지', $result['error']);
        }
        $this->assertSame(2, DB::table('onplat_payments')->where('status', 'pending')->count());
        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/inquiry'));
    }
}
