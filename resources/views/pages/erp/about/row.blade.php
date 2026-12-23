<div class="row-item">
    <div class="d-flex align-items-center justify-content-between mb-3">
        @if($page === 'branch')
            <strong>{{ $hints['name'] }}</strong>
        @else
            <strong>항목 <span data-index></span></strong>
            <div class="d-flex gap-2">
                <button class="btn btn-sm btn-outline-secondary" type="button" data-action="up" aria-label="위로 이동">↑</button>
                <button class="btn btn-sm btn-outline-secondary" type="button" data-action="down" aria-label="아래로 이동">↓</button>
                <button class="btn btn-sm btn-outline-danger" type="button" data-action="remove">삭제</button>
            </div>
        @endif
    </div>
    <div class="about-fields">
        @include('pages.erp.about.fields', ['schema' => $rowFields, 'prefix' => "rows[$id]", 'path' => "rows.$id"])
    </div>
</div>
