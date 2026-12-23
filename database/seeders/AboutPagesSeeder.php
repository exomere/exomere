<?php

namespace Database\Seeders;

use App\Models\ExCenter;
use App\Services\AboutPages;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

final class AboutPagesSeeder extends Seeder
{
    /** Import the original public pages once. Never overwrite an editor's changes. */
    public function run(AboutPages $pages): void
    {
        DB::transaction(function () use ($pages) {
            $now = now();
            $branches = null;
            foreach (AboutPages::PAGES as $page => $label) {
                foreach (AboutPages::LANGUAGES as $locale => $language) {
                    $snapshot = $pages->read($page, $locale);
                    if ($snapshot['version'] > 0) {
                        continue;
                    }

                    $content = $snapshot['content'];
                    if ($page === 'history') {
                        // The original button used the same label in every language.
                        $content['more'] = '더보기';
                    } elseif ($page === 'technology') {
                        // The legacy template showed only the patent title, number and description.
                        foreach (array_keys($content['rows']) as $index) {
                            $content['rows'][$index]['title_sub'] = '';
                        }
                    } elseif ($page === 'branch') {
                        $branches ??= ExCenter::active()->whereNotNull('address')->get()
                            ->mapWithKeys(fn ($center) => [$center->id => [
                                'name' => $center->name,
                                'address' => $center->address.$center->address_detail,
                                'hidden' => false,
                            ]])->all();
                        $content['rows'] = $branches;
                    }

                    DB::table('about_pages')->insert([
                        'page' => $page,
                        'locale' => $locale,
                        'content' => json_encode($content, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                        'version' => 1,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        });
    }
}
