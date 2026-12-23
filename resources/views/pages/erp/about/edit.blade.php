@extends('layouts/contentNavbarLayout')
@section('title', 'ABOUT US 관리')

@section('page-style')
<style>
    .about-edit {max-width: 1150px; margin:auto}
    .about-edit .about-nav {display:flex;flex-wrap:wrap;gap:.35rem}
    .about-nav a {padding:.55rem .9rem;border-radius:6px;color:#47566a}
    .about-nav a[aria-current] {background:#e8e9ff;color:#494bc4;font-weight:600}
    .about-edit .about-toolbar {position:sticky;top:.5rem;z-index:10;gap:1rem}
    .about-edit .about-block {padding:1.5rem;margin-top:1.3rem}
    .about-edit .about-fields {display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:1.15rem}
    .about-edit .wide {grid-column:1/-1}
    .about-edit .media-field {display:flex;align-items:center;gap:1rem}
    .about-edit .media-field img {width:110px;height:76px;object-fit:contain;border-radius:6px;background:#f1f3f6}
    .about-edit .media-field input {min-width:0}
    .about-edit .form-label {font-size:.88rem;text-transform:none}
    .about-edit .row-item {border:1px solid #d9dee3;padding:1rem;border-radius:8px;margin-top:1rem}
    .about-edit textarea {line-height:1.65}
    @media(max-width:760px){
        .about-edit .about-fields {grid-template-columns:minmax(0,1fr)}
        .about-edit .about-block {padding:1rem}
        .about-edit .media-field {flex-wrap:wrap}
        .about-edit .about-toolbar {top:0}
        .about-edit .about-nav a {padding:.45rem .6rem}
    }
</style>
@endsection

@section('content')
<div class="about-edit">
    <h4 class="fw-bold mb-3">ABOUT US 관리</h4>
    <nav class="about-nav mb-3" aria-label="페이지">
        @foreach($pages as $id => $name)
            <a href="{{ route('erp.about.edit', [$id, $locale]) }}" @if($id === $page) aria-current="page" @endif>{{ $name }}</a>
        @endforeach
    </nav>
    @if(session('about_saved'))
        <div class="alert alert-success" role="status">{{ session('about_saved') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger" role="alert">
            @foreach(array_unique($errors->all()) as $message)<div>{{ $message }}</div>@endforeach
            @if($errors->has('version'))
                <a href="{{ route('erp.about.edit', [$page, $locale]) }}">최신 내용 불러오기</a>
            @else
                <small>새 파일은 다시 선택해 주세요.</small>
            @endif
        </div>
    @endif
    <form id="about-form" method="post" action="{{ route('erp.about.save', [$page, $locale]) }}" enctype="multipart/form-data">
        @csrf
        <input type="hidden" name="version" value="{{ old('version', $version) }}">
        <div class="card p-3 about-toolbar d-flex flex-row flex-wrap align-items-center justify-content-between">
            <div class="about-nav" aria-label="편집 언어">
                @foreach($languages as $id => $name)
                    <a href="{{ route('erp.about.edit', [$page, $id]) }}" @if($id === $locale) aria-current="page" @endif>{{ $name }}</a>
                @endforeach
            </div>
            <button class="btn btn-primary" type="submit" @disabled($errors->has('version'))>{{ $languages[$locale] }} 저장</button>
        </div>
        <section class="card about-block">
            <h5 class="mb-2">{{ $pages[$page] }} · {{ $languages[$locale] }}</h5>
            <p class="text-muted mb-4 small">저장하면 선택한 언어에만 바로 반영됩니다. {{ $updated ? '마지막 저장 '.$updated : '현재 기존 홈페이지 내용을 사용하고 있습니다.' }}</p>
            <div class="about-fields">
                @include('pages.erp.about.fields', ['schema' => $fields, 'values' => $content, 'prefix' => 'fields', 'path' => 'fields', 'hints' => []])
            </div>
            <small class="text-muted mt-3">이미지는 JPG, PNG, WebP 형식으로 최대 {{ $limits['image'] }}MB까지 등록할 수 있습니다. @if($page === 'cibi') PDF는 최대 {{ $limits['pdf'] }}MB입니다. @endif 새 파일을 선택하지 않으면 기존 파일을 유지합니다.</small>
        </section>

        @if($rowFields)
            <section class="card about-block">
                <h5 class="mb-1">{{ $pages[$page] }} 항목</h5>
                @if($page === 'branch')
                    <small>ERP의 활성 지점을 표시합니다. 비워 두면 기존 지점명과 주소를 사용하며, 지도는 ERP 주소와 연결됩니다.</small>
                @else
                    <small>위에서부터 순서대로 표시됩니다. 화살표로 순서를 바꿀 수 있습니다.</small>
                @endif
                <div id="about-rows">
                    @php
                        $rowIds = array_keys($content['rows']);
                        if ($page !== 'branch' && is_array(old('rows'))) {
                            $rowIds = array_keys(old('rows'));
                        }
                    @endphp
                    @foreach($rowIds as $id)
                        @include('pages.erp.about.row', ['values' => $content['rows'][$id] ?? [], 'hints' => $centers[$id] ?? []])
                    @endforeach
                </div>
                @if($page !== 'branch')
                    <template id="about-template">
                        @include('pages.erp.about.row', ['id' => 'NEWROW', 'values' => [], 'hints' => []])
                    </template>
                    <button type="button" class="btn btn-outline-primary mt-3" id="about-add">+ 항목 추가</button>
                @elseif(!$centers)
                    <p class="mt-3">주소가 등록된 활성 지점이 없습니다.</p>
                @endif
            </section>
        @endif
    </form>
</div>
@endsection

@section('page-script')
<script>
(() => {
    const form = document.getElementById('about-form');
    const rows = document.getElementById('about-rows');
    let dirty = false;
    const showUnavailable = img => {
        img.hidden = true;
        img.nextElementSibling.hidden = false;
    };
    form.addEventListener('error', event => {
        if (event.target.matches('.media-field img')) showUnavailable(event.target);
    }, true);
    form.querySelectorAll('img[src]').forEach(img => {
        if (img.complete && !img.naturalWidth) showUnavailable(img);
    });
    form.addEventListener('input', () => dirty = true);
    form.addEventListener('change', event => {
        dirty = true;
        if (event.target.type !== 'file') return;
        const input = event.target;
        if (input.files[0]?.size > Number(input.dataset.limit) * 1024 * 1024) {
            alert('파일 용량이 너무 큽니다.');
            input.value = '';
        }
        const preview = input.closest('.media-field').querySelector('img');
        if (!preview) return;
        if (preview.src.startsWith('blob:')) URL.revokeObjectURL(preview.src);
        preview.nextElementSibling.hidden = true;
        const url = input.files[0] ? URL.createObjectURL(input.files[0]) : preview.dataset.original;
        preview.hidden = !url;
        if (url) preview.src = url;
        else preview.removeAttribute('src');
    });
    form.addEventListener('submit', () => {
        dirty = false;
        form.querySelector('[type=submit]').disabled = true;
    });
    window.addEventListener('beforeunload', event => {
        if (dirty) { event.preventDefault(); event.returnValue = ''; }
    });
    window.addEventListener('pageshow', event => {
        if (event.persisted && !document.querySelector('.about-edit .alert-danger')) form.querySelector('[type=submit]').disabled = false;
    });
    const add = document.getElementById('about-add');
    if (!add) return;
    const refresh = () => {
        add.disabled = rows.children.length >= 150;
        Array.from(rows.children).forEach((row, i) => {
            row.querySelector('[data-index]').textContent = i + 1;
            row.querySelector('[data-action=up]').disabled = i === 0;
            row.querySelector('[data-action=down]').disabled = i === rows.children.length - 1;
            row.querySelector('[data-action=remove]').disabled = rows.children.length === 1;
        });
    };
    let nextId = Date.now();
    add.addEventListener('click', () => {
        const template = document.getElementById('about-template');
        rows.insertAdjacentHTML('beforeend', template.innerHTML.replaceAll('NEWROW', 'new' + nextId++));
        refresh();
        dirty = true;
        rows.lastElementChild.querySelector('input, textarea').focus();
    });
    rows.addEventListener('click', event => {
        const button = event.target.closest('button[data-action]');
        if (!button) return;
        const row = button.closest('.row-item');
        switch (button.dataset.action) {
            case 'up': row.previousElementSibling.before(row); break;
            case 'down': row.nextElementSibling.after(row); break;
            case 'remove':
                if (!confirm('선택한 항목을 삭제할까요? 저장한 후 홈페이지에 반영됩니다.')) return;
                row.remove();
                break;
        }
        dirty = true;
        refresh();
    });
    refresh();
})();
</script>
@endsection
