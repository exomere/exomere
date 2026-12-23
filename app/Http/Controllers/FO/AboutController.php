<?php

namespace App\Http\Controllers\FO;

use App\Services\AboutPages;

class AboutController extends BaseController
{
    public function show(AboutPages $pages, string $page = 'about')
    {
        $locale = array_key_exists(app()->getLocale(), AboutPages::LANGUAGES) ? app()->getLocale() : 'ko';
        $data = $pages->read($page, $locale);
        $about = $data['content'];
        $contents = $about['rows'];
        $centers = $data['centers'];

        return view("pages.about.$page", compact('about', 'contents', 'centers'));
    }
}
