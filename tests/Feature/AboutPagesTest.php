<?php

namespace Tests\Feature;

use App\Models\ExMember;
use App\Services\AboutPages;
use Database\Seeders\AboutPagesSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AboutPagesTest extends TestCase
{
    private const URL = '/management/erp/about';

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'about_test', 'database.connections.about_test' => [
            'driver' => 'sqlite', 'database' => ':memory:',
        ]]);
        (require database_path('migrations/2026_12_23_000002_create_about_pages_table.php'))->up();
        DB::statement('CREATE TABLE ex_notices (id INTEGER, nation TEXT, deleted_at TEXT)');
        DB::statement('CREATE TABLE ex_center (id INTEGER, name TEXT, address TEXT, address_detail TEXT, is_active TEXT)');
        DB::statement("INSERT INTO ex_center VALUES (8,'Center A','Seoul','101','Y'),(12,'Center B','Busan','102','N')");
        $this->withoutExceptionHandling([\Illuminate\Validation\ValidationException::class]);
    }

    private function loginAs(string $id = 'oley'): void
    {
        $this->actingAs(new ExMember(['id' => 1, 'member_id' => $id]))
            ->withSession(['member_id' => $id, 'member_level' => 99, 'member_type' => 'admin']);
    }

    private function form(string $page, string $locale = 'ko'): array
    {
        $snapshot = app(AboutPages::class)->read($page, $locale);
        $content = $snapshot['content'];
        $form = ['version' => $snapshot['version']];
        foreach (AboutPages::fields($page) as $key => $label) {
            if (! in_array(AboutPages::type($key), ['image', 'pdf'])) {
                $form['fields'][$key] = $content[$key];
            }
        }
        foreach ($content['rows'] as $id => $row) {
            unset($row['image']);
            $form['rows'][$id] = $row ?: ['name' => '', 'address' => ''];
        }

        return $form;
    }

    public function test_import_preserves_legacy_content_and_skips_saved_translations(): void
    {
        $this->seed(AboutPagesSeeder::class);
        $this->assertDatabaseCount('about_pages', 28);
        $pages = app(AboutPages::class);
        foreach (AboutPages::LANGUAGES as $locale => $name) {
            $this->assertSame(__('messages.about_content', [], $locale), $pages->read('about', $locale)['content']['description']);
            $this->assertSame('더보기', $pages->read('history', $locale)['content']['more']);
            $this->assertSame('', $pages->read('technology', $locale)['content']['rows'][0]['title_sub']);
            $this->assertSame('Seoul101', $pages->read('branch', $locale)['content']['rows'][8]['address']);
        }
        $this->loginAs();
        $form = $this->form('about', 'en');
        $form['fields']['title'] = 'Edited after import';
        $this->post(self::URL.'/about/en', $form)->assertSessionHasNoErrors();
        DB::table('about_pages')->where(['page' => 'history', 'locale' => 'jp'])->delete();
        $this->seed(AboutPagesSeeder::class);
        $this->assertDatabaseCount('about_pages', 28);
        $this->assertSame('Edited after import', $pages->read('about', 'en')['content']['title']);
        $this->assertSame(2, $pages->read('about', 'en')['version']);
    }

    public function test_access_requires_the_exact_authenticated_account(): void
    {
        $this->withExceptionHandling();
        $this->get(self::URL)->assertRedirect(route('login'));
        $this->postJson(self::URL.'/about/ko')->assertUnauthorized();
        foreach (['OLEY', 'other'] as $id) {
            $this->loginAs($id);
            $this->withSession(['member_id' => 'oley']);
            $this->get(self::URL)->assertForbidden();
            $this->post(self::URL.'/about/ko')->assertForbidden();
            $this->view('layouts.sections.menu.verticalMenu')->assertDontSee('ABOUT US 관리');
        }
        $this->assertDatabaseCount('about_pages', 0);
    }

    public function test_all_pages_and_languages_render_and_save_independently(): void
    {
        $this->loginAs();
        $this->get(self::URL)->assertOk()->assertSee('ABOUT US 관리');
        foreach (AboutPages::PAGES as $page => $name) {
            foreach (AboutPages::LANGUAGES as $locale => $language) {
                $url = self::URL."/$page/$locale";
                $this->get($url)->assertOk()->assertSee($name)->assertSee($language);
                $form = $this->form($page, $locale);
                $form['fields']['title'] = "Test $page $locale";
                $this->post($url, $form)->assertSessionHasNoErrors()->assertRedirect($url);
                $this->withSession(compact('locale'))->get($page === 'about' ? '/about' : '/about/'.$page)
                    ->assertOk()->assertSee("Test $page $locale");
            }
        }
        $this->assertDatabaseCount('about_pages', 28);
        $this->withSession(['locale' => 'ko'])->get('/about')->assertSee('Test about ko')->assertDontSee('Test about en');
    }

    public function test_unsafe_paths_and_conflicting_edits_are_rejected(): void
    {
        $this->loginAs();
        $form = $this->form('about');
        $url = self::URL.'/about/ko';
        $form['fields']['left'] = 'https://example.org/fake';
        $this->post($url, $form)->assertSessionHasErrors('fields.left');
        unset($form['fields']['left']);
        $form['fields']['description'] = '<script>alert(1)</script>';
        $this->post($url, $form)->assertSessionHasNoErrors();
        $this->post($url, $form)->assertSessionHasErrors('version');
        $this->get('/about')->assertSee($form['fields']['description'])->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_rows_keep_their_images_on_reorder_and_support_new_uploads(): void
    {
        $this->loginAs();
        Storage::fake('public');
        $form = $this->form('core');
        $form['rows'] = [1 => $form['rows'][1], 0 => $form['rows'][0], 'new1' => [
            'title' => 'New item', 'description' => 'New description', 'image' => UploadedFile::fake()->image('photo.png'),
        ]];
        $this->post(self::URL.'/core/ko', $form)->assertSessionHasNoErrors();
        $rows = app(AboutPages::class)->read('core', 'ko')['content']['rows'];
        $this->assertSame(config('contents.core.ko.1.image'), $rows[0]['image']);
        Storage::disk('public')->assertExists(substr($rows[2]['image'], 8));
        $this->get('/about/core')->assertSee('New description');
    }

    public function test_branch_labels_follow_active_erp_centers(): void
    {
        $this->loginAs();
        $form = $this->form('branch', 'en');
        $form['rows'][8]['name'] = 'New label';
        $this->post(self::URL.'/branch/en', $form)->assertSessionHasNoErrors();
        $this->withSession(['locale' => 'en'])->get('/about/branch')->assertSee('New label')->assertDontSee('Center B');
        DB::table('ex_center')->where('id', 8)->update(['is_active' => 'N']);
        $this->get('/about/branch')->assertDontSee('New label');
    }

    public function test_download_is_limited_to_pdf_and_does_not_replace_other_languages(): void
    {
        $this->loginAs();
        Storage::fake('public');
        $form = $this->form('cibi', 'jp');
        $url = self::URL.'/cibi/jp';
        $form['fields']['pdf'] = UploadedFile::fake()->image('logo.png');
        $this->post($url, $form)->assertSessionHasErrors('fields.pdf');
        $form['fields']['pdf'] = UploadedFile::fake()->createWithContent('logo.pdf', "%PDF-1.4\n%%EOF");
        $this->post($url, $form)->assertSessionHasNoErrors();
        $path = app(AboutPages::class)->read('cibi', 'jp')['content']['pdf'];
        Storage::disk('public')->assertExists(substr($path, 8));
        $this->withSession(['locale' => 'jp'])->get('/about/cibi')->assertSee($path);
        $this->withSession(['locale' => 'ko'])->get('/about/cibi')->assertDontSee($path);
    }

    public function test_history_can_be_replaced_with_one_group_and_escapes_each_line(): void
    {
        $this->loginAs();
        $form = $this->form('history');
        $form['rows'] = ['new1' => ['year' => '2026년', 'month' => '12월', 'events' => "One\nTwo\nThree\n<Four>"]];
        $this->post(self::URL.'/history/ko', $form)->assertSessionHasNoErrors();
        $this->get('/about/history')->assertSeeInOrder(['2026년', '12월', 'One', 'Two', 'Three', '<Four>', '더보기'])
            ->assertDontSee('엑소미어 창립');
    }
}
