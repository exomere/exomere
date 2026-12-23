<?php

namespace App\Services;

use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

final class OnPlatPayment
{
    private const UNCERTAIN = ['', 'P005', 'P006', 'P999', 'X001', 'X999'];

    public function authorize(string $token, int $index, int $memberId, #[\SensitiveParameter] array $data): array
    {
        $director = (string) (session('director_code') ?: '29151');
        $keys = config('services.onplat.directors');
        $dedicated = is_array($keys) && array_key_exists($director, $keys);
        $secret = $dedicated ? $keys[$director] : config('services.onplat.secret');
        if (! is_array($keys) || ! is_string($secret) || ! preg_match('/^[!-~]+$/D', $secret)) {
            return ['error' => '카드 결제 설정을 확인해 주세요.'];
        }

        foreach ($data as $value) {
            if (! is_scalar($value)) {
                return ['error' => '카드 정보를 확인해 주세요.'];
            }
        }
        $amount = str_replace(',', '', $data['amount']);
        $number = preg_replace('/[\s-]/', '', $data['number']);
        $phone = preg_replace('/[\s-]/', '', $data['phone']);
        $dob = str_replace('-', '', $data['dob']);
        $ip = request()->ip();
        if (! preg_match('/^[a-f0-9]{32}$/D', $token)) {
            return ['error' => '주문서 정보가 유효하지 않습니다. 주문서를 새로 열어 주세요.'];
        }
        if (! ctype_digit($amount) || (string) (int) $amount !== $amount) {
            return ['error' => '결제 금액의 형식을 확인해 주세요.'];
        }
        if ((int) $amount < 1000) {
            return ['error' => '카드 결제는 1,000원 이상부터 가능합니다.'];
        }
        if (! preg_match('/^\d{12,19}$/D', $number)) {
            return ['error' => '카드번호를 확인해 주세요.'];
        }
        if (! preg_match('/^\d{2}(0[1-9]|1[0-2])$/D', $data['expiry'])) {
            return ['error' => '카드 유효기간의 월과 연도를 확인해 주세요.'];
        }
        if (! preg_match('/^(\d{6}|\d{10})$/D', $dob)) {
            return ['error' => '생년월일 6자리(YYMMDD) 또는 사업자등록번호 10자리를 확인해 주세요.'];
        }
        if ((strlen($dob) === 6 || $data['pin'] !== '') && ! preg_match('/^\d{2}$/D', $data['pin'])) {
            return ['error' => '카드 비밀번호 앞 두 자리를 확인해 주세요.'];
        }
        if (! preg_match('/^\d{1,2}$/D', $data['installment'])) {
            return ['error' => '할부 개월 수를 확인해 주세요.'];
        }
        if (! trim($data['name'])) {
            return ['error' => '카드 소유자 이름을 확인해 주세요.'];
        }
        if (! ctype_digit($phone)) {
            return ['error' => '결제자 전화번호를 확인해 주세요. 쇼핑몰에서는 회원정보에 등록된 번호를 사용합니다.'];
        }
        if (! trim($data['product']) || ! $ip) {
            return ['error' => '주문 정보를 확인할 수 없습니다. 고객센터에 문의해 주세요.'];
        }

        // The same form submission must reserve the same ID, including each split payment.
        $track = 'EX'.substr(hash('sha256', "$memberId:$token:$index"), 0, 30);
        $day = (int) now('Asia/Seoul')->format('Ymd');
        $pending = ['error' => "결제 내역 확인이 필요합니다. 다시 결제하지 마시고 고객센터에 문의해 주세요. 거래 참조번호 $track"];
        try {
            DB::table('onplat_payments')->insert([
                'track_id' => $track, 'member_id' => $memberId, 'amount' => (int) $amount,
                'director_code' => $director, 'account' => $dedicated ? "director-$director" : 'EXOMERE',
                'trx_day' => $day, 'created_at' => now(), 'updated_at' => now(),
            ]);
        } catch (UniqueConstraintViolationException) {
            return $pending;
        }

        $payload = [
            'trackId' => $track, 'amount' => (int) $amount, 'number' => $number,
            'expiry' => $data['expiry'], 'dob' => $dob, 'installment' => (int) $data['installment'],
            'remoteIp' => $ip, 'customer' => ['name' => $data['name'], 'phoneNo' => $phone],
            'products' => [['name' => $data['product']]],
        ];
        if ($data['pin'] !== '') {
            $payload['pin'] = $data['pin'];
        }

        $result = $this->post($secret, 'authorize', $payload);
        $code = $result['resultCd'] ?? '';
        $inquired = in_array($code, self::UNCERTAIN, true);
        if ($inquired) {
            $result = $this->post($secret, 'inquiry', ['trxDay' => $day, 'trackId' => $track]);
            $code = $result['resultCd'] ?? '';
        }

        $row = DB::table('onplat_payments')->where('track_id', $track);
        $fields = ['updated_at' => now(), 'result_code' => preg_match('/^[A-Z0-9]{4}$/D', $code) ? $code : null];
        if ($code !== '0000') {
            if ($inquired || ! preg_match('/^[A-Z0-9]{4}$/D', $code)) {
                $row->update($fields);

                return $pending;
            }
            $row->update($fields + ['status' => 'declined']);

            return ['error' => "카드 승인이 거절되었습니다. 오류 코드 $code"];
        }

        if (($result['trackId'] ?? null) !== $track || ($result['trxType'] ?? null) !== 'authorize'
            || (string) ($result['amount'] ?? '') !== $amount
            || empty($result['trxId']) || empty($result['authCd'])
            || ! preg_match('/^\d{14}$/D', $result['trxDate'] ?? '')) {
            return $pending;
        }

        $row->update($fields + [
            'status' => 'approved', 'trx_id' => $result['trxId'],
            'auth_code' => $result['authCd'], 'trx_date' => $result['trxDate'],
        ]);

        return [
            'track_id' => $track, 'card_company' => $data['company'],
            'card_name' => $result['issuer'] ?? $data['company'],
            'card_number' => '****-****-****-'.substr($number, -4),
            'card_payment_price' => (int) $amount, 'card_month_plan' => (int) $data['installment'],
            'card_approval_number' => $result['authCd'], 'card_approval_name' => $data['name'],
            'card_approval_date' => substr($result['trxDate'], 0, 8),
        ];
    }

    private function post(#[\SensitiveParameter] string $secret, string $action, #[\SensitiveParameter] array $payload): array
    {
        try {
            $response = Http::acceptJson()->asJson()->withoutRedirecting()
                ->connectTimeout(5)->timeout($action === 'authorize' ? 25 : 8)
                ->withHeaders(['Authorization' => $secret])
                ->post("https://api.onplat.kr/api/v1/payment/$action", $payload);
            $body = $response->json();

            return $response->successful() && is_string($body['resultCd'] ?? null) ? $body : [];
        } catch (ConnectionException) {
            return [];
        }
    }

    public function attach(array $tracks, int $orderId): void
    {
        if ($tracks) {
            DB::table('onplat_payments')->whereIn('track_id', $tracks)
                ->whereNull('order_id')->where('status', 'approved')
                ->update(['order_id' => $orderId, 'updated_at' => now()]);
        }
    }
}
