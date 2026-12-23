<?php

namespace App\Http\Controllers\Admin;

use App\Services\AboutPages;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

final class AboutPageController
{
    public function edit(AboutPages $pages, string $page = 'about', string $locale = 'ko')
    {
        $maxMb = UploadedFile::getMaxFilesize() / 1048576;

        return view('pages.erp.about.edit', $pages->read($page, $locale) + [
            'page' => $page, 'locale' => $locale, 'pages' => AboutPages::PAGES,
            'limits' => ['image' => min(5, $maxMb), 'pdf' => min(10, $maxMb)],
            'languages' => AboutPages::LANGUAGES, 'fields' => AboutPages::fields($page),
            'rowFields' => AboutPages::rowFields($page),
        ]);
    }

    public function save(Request $request, AboutPages $pages, string $page, string $locale)
    {
        $snapshot = $pages->read($page, $locale);
        $version = (int) $snapshot['version'];
        $current = $snapshot['content'];
        $fields = AboutPages::fields($page);
        $rowFields = AboutPages::rowFields($page);
        $rules = ['version' => ['required', 'integer'], 'fields' => ['required', 'array']];
        $labels = [];
        $groups = ['fields' => [$fields, $current]];
        if ($rowFields) {
            $rows = $request->input('rows', []);
            abort_unless(is_array($rows), 422);
            if ($page === 'branch') {
                if (array_keys($rows) !== array_keys($snapshot['centers'])) {
                    throw ValidationException::withMessages(['version' => '지점 목록이 바뀌었습니다. 최신 내용을 다시 불러와 주세요.']);
                }
            } else {
                $rules['rows'] = ['required', 'array', 'min:1', 'max:150'];
            }
            foreach ($rows as $id => $row) {
                abort_unless(is_array($row) && preg_match('/^(?:[0-9]+|new[0-9]+)$/D', (string) $id), 422);
                $groups["rows.$id"] = [$rowFields, $current['rows'][$id] ?? []];
            }
        }
        foreach ($groups as $prefix => [$schema, $old]) {
            foreach ($schema as $key => $label) {
                $path = "$prefix.$key";
                $labels[$path] = $label;
                $required = AboutPages::optional($key) ? 'nullable' : 'required';
                $rules[$path] = match (AboutPages::type($key)) {
                    'image' => [isset($old[$key]) ? 'nullable' : 'required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
                    'pdf' => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
                    'hidden' => ['nullable', 'boolean'],
                    'color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/D'],
                    'textarea' => ['required', 'string', 'max:15000'],
                    default => [$required, 'string', 'max:500'],
                };
            }
        }
        $request->validate($rules, [
            'required' => ':attribute 항목을 입력해 주세요.',
            'rows.max' => '항목은 150개까지 등록할 수 있습니다.',
            'rows.required' => '최소 한 개의 항목을 남겨 주세요.',
            'mimes' => ':attribute 파일 형식을 확인해 주세요.',
            'max.file' => ':attribute 파일이 허용 용량을 초과합니다.',
            'max.string' => ':attribute 항목을 :max자 이내로 입력해 주세요.',
        ], $labels);

        $conflict = '다른 창에서 먼저 저장했습니다. 최신 내용을 다시 불러온 후 수정해 주세요.';
        if ($request->integer('version') !== $version) {
            throw ValidationException::withMessages(['version' => $conflict]);
        }

        $uploaded = [];
        $content = ['rows' => []];
        try {
            foreach ($groups as $prefix => [$schema, $old]) {
                $values = [];
                foreach ($schema as $key => $label) {
                    $path = "$prefix.$key";
                    $type = AboutPages::type($key);
                    if (in_array($type, ['image', 'pdf'], true)) {
                        if ($request->hasFile($path)) {
                            $file = $request->file($path);
                            $stored = $file->store("about/$page/$locale", 'public');
                            if (! $stored) {
                                throw ValidationException::withMessages([$path => '파일을 저장할 수 없습니다.']);
                            }
                            $uploaded[] = $stored;
                            $values[$key] = "storage/$stored";
                        } else {
                            $values[$key] = $old[$key];
                        }
                    } else {
                        $values[$key] = $type === 'hidden' ? $request->boolean($path) : (string) $request->input($path);
                    }
                }
                if ($prefix === 'fields') {
                    $content += $values;
                } elseif ($page === 'branch') {
                    $content['rows'][substr($prefix, 5)] = $values;
                } else {
                    $content['rows'][] = $values;
                }
            }
            $data = ['content' => json_encode($content, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), 'version' => $version + 1, 'updated_at' => now()];
            $identity = compact('page', 'locale');
            if ($version === 0) {
                DB::table('about_pages')->insert($identity + $data + ['created_at' => now()]);
            } elseif (! DB::table('about_pages')->where($identity)->where('version', $version)->update($data)) {
                throw ValidationException::withMessages(['version' => $conflict]);
            }
        } catch (\Throwable $e) {
            if ($uploaded) {
                Storage::disk('public')->delete($uploaded);
            }
            if ($e instanceof UniqueConstraintViolationException) {
                throw ValidationException::withMessages(['version' => $conflict]);
            }
            throw $e;
        }

        return redirect()->route('erp.about.edit', $identity)->with('about_saved', '저장한 내용을 홈페이지에 반영했습니다.');
    }
}
