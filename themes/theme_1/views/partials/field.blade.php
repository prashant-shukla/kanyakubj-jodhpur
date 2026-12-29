{{-- Text input or textarea with label, old value and error --}}
@php
    $id ??= $name;
    $type ??= 'text';
    $required ??= true;
@endphp
<div class="{{ $class ?? '' }}">
    <label for="{{ $id }}">{{ $label }} @unless ($required)<span class="opt">{{ __('(वैकल्पिक)') }}</span>@endunless</label>
    @if ($type === 'textarea')
        <textarea id="{{ $id }}" name="{{ $name }}" @required($required) @error($name) aria-invalid="true" aria-describedby="{{ $id }}-err" @enderror>{{ old($name) }}</textarea>
    @else
        <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}" @if ($type !== 'file') value="{{ old($name) }}" @endif @required($required) @error($name) aria-invalid="true" aria-describedby="{{ $id }}-err" @enderror
            @foreach ($attrs ?? [] as $k => $v) {{ $k }}="{{ $v }}" @endforeach>
    @endif
    @error($name)<p class="err" id="{{ $id }}-err">{{ $message }}</p>@enderror
</div>
