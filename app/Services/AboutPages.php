<?php

namespace App\Services;

use App\Models\ExCenter;
use Illuminate\Support\Facades\DB;

final class AboutPages
{
    public const PAGES = [
        'about' => '기업소개', 'philosophy' => '경영이념', 'history' => '연혁',
        'cibi' => 'CI/BI 소개', 'core' => '핵심 성분', 'technology' => '특허 기술', 'branch' => '지점 안내',
    ];

    public const LANGUAGES = ['ko' => '한국어', 'en' => 'English', 'jp' => '日本語', 'cn' => '中文'];

    // Only the keys declared here are editable. Paths always come from defaults or server-side uploads.
    public static function fields(string $page): array
    {
        return ['title' => '페이지 제목', 'subtitle' => '상단 소개 문구', 'background' => '상단 배경 이미지'] + match ($page) {
            'about' => ['heading' => '본문 제목', 'description' => '기업 소개문', 'left' => '왼쪽 이미지', 'right' => '오른쪽 이미지', 'bottom' => '하단 이미지'],
            'cibi' => [
                'signature' => '로고 영역 제목', 'logo' => '기본 로고', 'horizontal' => '가로 로고', 'description' => '로고 설명',
                'download' => '다운로드 버튼 문구', 'pdf' => 'CI/BI 자료', 'colors' => '색상 영역 제목', 'color' => '대표 색상',
                'pantone' => 'PANTONE', 'cmyk' => 'CMYK', 'rgb' => 'RGB',
                'brightness' => '명도 제목', 'brightnessImage' => '명도 이미지', 'saturation' => '채도 제목',
                'saturationImage' => '채도 이미지', 'contrast' => '배경 제목', 'contrastImage' => '배경 이미지',
            ],
            'core', 'technology' => ['note' => '하단 안내 문구'],
            'history' => ['more' => '더보기 버튼 문구'],
            'branch' => ['map' => '지도에 처음 표시할 주소'],
            default => [],
        };
    }

    public static function rowFields(string $page): array
    {
        return match ($page) {
            'philosophy' => ['title' => '제목', 'description' => '설명', 'image' => '이미지'],
            'history' => ['year' => '연도', 'month' => '월', 'events' => '주요 내용 (한 줄에 한 건)'],
            'core', 'technology' => ['title' => '탭 제목', 'title_sub' => '부제', 'code' => '특허 번호', 'description' => '설명', 'image' => '이미지'],
            'branch' => ['name' => '지점 표시명', 'address' => '표시 주소', 'hidden' => '이 언어에서 숨기기'],
            default => [],
        };
    }

    public static function optional(string $key): bool
    {
        return in_array($key, ['subtitle', 'name', 'address', 'map', 'title_sub', 'code', 'note'], true);
    }

    public static function type(string $key): string
    {
        return match ($key) {
            'image','background','left','right','bottom','logo','horizontal','brightnessImage','saturationImage','contrastImage' => 'image',
            'description','events','heading' => 'textarea',
            'pdf','color','hidden' => $key,
            default => 'text',
        };
    }

    public function read(string $page, string $locale): array
    {
        $record = DB::table('about_pages')->where(compact('page', 'locale'))->first();
        $content = $record ? json_decode($record->content, true, 512, JSON_THROW_ON_ERROR) : $this->defaults($page, $locale);
        $centers = [];
        if ($page === 'branch') {
            // Retain only active branches on screen. A blank translation follows the ERP record.
            foreach (ExCenter::active()->whereNotNull('address')->orderBy('id')->get() as $center) {
                $centers[$center->id] = ['name' => $center->name, 'address' => trim($center->address.' '.$center->address_detail)];
            }
            $content['rows'] = array_replace(array_fill_keys(array_keys($centers), []), array_intersect_key($content['rows'], $centers));
        }

        return ['content' => $content, 'version' => $record->version ?? 0, 'updated' => $record->updated_at ?? null, 'centers' => $centers];
    }

    private function defaults(string $page, string $locale): array
    {
        $t = fn ($key) => __($key, [], $locale);
        $values = [
            'title' => $t("gnb.$page"), 'subtitle' => $t("gnb.{$page}_title"),
            'background' => 'https://cdn.pixabay.com/photo/2020/03/29/19/20/theatre-4981936_1280.jpg',
        ];
        $rows = [];
        switch ($page) {
            case 'about':
                $values += ['heading' => $t('messages.about_head'), 'description' => $t('messages.about_content'),
                    'left' => 'assets/img/elements/about_img_01.png', 'right' => 'assets/img/elements/about_img_02.jpg',
                    'bottom' => 'assets/img/elements/about_img_03.png'];
                break;
            case 'philosophy':
                foreach (['2024/07/15/06/52/dna-8895875_1280.png', '2021/10/11/17/37/handshake-6701408_1280.jpg',
                    '2018/12/20/06/53/network-3885328_1280.jpg', '2017/02/01/13/53/analysis-2030265_1280.jpg'] as $index => $path) {
                    $n = $index + 1;
                    $rows[] = ['title' => $t("messages.philosophy_content_head_$n"), 'description' => $t("messages.philosophy_content_$n"),
                        'image' => "https://cdn.pixabay.com/photo/$path"];
                }
                break;
            case 'history':
                $values['more'] = ['ko' => '더보기', 'en' => 'Show more', 'jp' => 'もっと見る', 'cn' => '查看更多'][$locale];
                foreach (config("contents.history.$locale") as $year => $months) {
                    foreach ($months as $month => $events) {
                        $rows[] = ['year' => (string) $year, 'month' => (string) $month, 'events' => implode("\n", $events)];
                    }
                }
                break;
            case 'cibi':
                $values += [
                    'signature' => 'Signature System', 'logo' => 'img/logo.svg', 'horizontal' => 'img/logo_horizontal.png',
                    'description' => $t('messages.cibi_content'), 'download' => $t('common.download'), 'pdf' => 'uploads/EXOMERE_CIBI_LOGO.pdf',
                    'colors' => 'Color System', 'color' => '#cf5733', 'pantone' => '2026C', 'cmyk' => 'C18 M78 Y83 K0', 'rgb' => 'R207 G87 B51',
                    'brightness' => $t('messages.cibi_brightness'), 'brightnessImage' => 'assets/img/elements/color_system_brightness.png',
                    'saturation' => $t('messages.cibi_saturation'), 'saturationImage' => 'assets/img/elements/color_system_saturation.png',
                    'contrast' => $t('messages.cibi_background'), 'contrastImage' => 'assets/img/elements/color_system_black.png',
                ];
                break;
            case 'core':
            case 'technology':
                $values['note'] = $t('messages.core_raw');
                $rows = config("contents.$page.$locale");
                break;
            case 'branch':
                $values['map'] = '';
                break;
        }

        return $values + ['rows' => $rows];
    }
}
