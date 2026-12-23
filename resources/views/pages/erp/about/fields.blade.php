@foreach($schema as $key => $label)
    @php
        $type = \App\Services\AboutPages::type($key);
        $name = $prefix.'['.$key.']';
        $field = $path.'.'.$key;
        $inputId = str_replace('.', '-', $field);
        $existing = $values[$key] ?? '';
        $value = old($field, $existing);
        $optional = \App\Services\AboutPages::optional($key);
    @endphp
    <div @class(['wide' => in_array($type, ['textarea','image','pdf']) || $key === 'map'])>
        @if($type === 'hidden')
            <label class="form-check">
                <input type="checkbox" name="{{ $name }}" value="1" class="form-check-input" @checked(old('rows') ? old($field) : $existing)>
                {{ $label }}
            </label>
        @else
            <label class="form-label" for="{{ $inputId }}">{{ $label }}</label>
            @if($type === 'image' || $type === 'pdf')
                <div class="media-field">
                    @if($type === 'image')
                        <img @if($existing) src="{{ asset($existing) }}" data-original="{{ asset($existing) }}" @else hidden @endif alt="{{ $label }}" loading="lazy">
                        <small class="text-muted text-nowrap" hidden>미리보기 불가</small>
                    @elseif($existing)
                        <a href="{{ asset($existing) }}" class="text-nowrap" target="_blank" rel="noopener">현재 PDF 보기</a>
                    @endif
                    <input class="form-control" type="file" name="{{ $name }}" id="{{ $inputId }}"
                           data-limit="{{ $limits[$type] }}" @required(!$existing)
                           accept="{{ $type === 'pdf' ? 'application/pdf' : 'image/jpeg,image/png,image/webp' }}">
                </div>
            @elseif($type === 'textarea')
                <textarea class="form-control" name="{{ $name }}" id="{{ $inputId }}" required maxlength="15000"
                          rows="{{ $key === 'heading' ? 2 : 5 }}">{{ $value }}</textarea>
            @else
                <input type="{{ $type }}" class="form-control" id="{{ $inputId }}" name="{{ $name }}"
                       maxlength="500" @required(!$optional) value="{{ $value }}" placeholder="{{ $hints[$key] ?? '' }}">
            @endif
        @endif
        @error($field)<div class="text-danger small mt-1">{{ $message }}</div>@enderror
    </div>
@endforeach
