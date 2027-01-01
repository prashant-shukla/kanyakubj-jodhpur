{{-- One field of the marriage profile form, filled from the saved profile --}}
@php $type ??= 'text'; $required ??= false; $value = old($name, $profile->$name); @endphp
<div class="{{ $class ?? '' }}">
    <label for="{{ $name }}">{{ $label }} @unless ($required)<span class="opt">{{ __('(वैकल्पिक)') }}</span>@endunless</label>
    @isset($options)
        <select class="select" id="{{ $name }}" name="{{ $name }}" @required($required) @error($name) aria-invalid="true" aria-describedby="{{ $name }}-err" @enderror>
            <option value="">{{ $empty ?? __('चुनें') }}</option>
            @foreach ($options as $key => $text)<option value="{{ $key }}" @selected((string) $value === (string) $key)>{{ \App\Support\Site::label($text) }}</option>@endforeach
        </select>
    @elseif ($type === 'textarea')
        <textarea id="{{ $name }}" name="{{ $name }}" maxlength="1500" @required($required) @error($name) aria-invalid="true" aria-describedby="{{ $name }}-err" @enderror>{{ $value }}</textarea>
    @else
        <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" value="{{ $type === 'date' ? substr((string) $value, 0, 10) : $value }}" {{ $attrs ?? '' }} @required($required) @error($name) aria-invalid="true" aria-describedby="{{ $name }}-err" @enderror>
    @endisset
    @isset($help)<small>{{ $help }}</small>@endisset
    @error($name)<p class="err" id="{{ $name }}-err">{{ $message }}</p>@enderror
</div>
