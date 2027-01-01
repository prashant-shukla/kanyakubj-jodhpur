@php use App\Support\Site; @endphp
<div class="portrait {{ ($framed ?? false) ? 'framed' : '' }}">
    @if ($path)
        <img src="{{ Site::media($path) }}" alt="{{ $name }}" loading="lazy">
    @else
        <span class="initial" aria-hidden="true">{{ grapheme_substr($name, 0, 1) }}</span>
    @endif
</div>
