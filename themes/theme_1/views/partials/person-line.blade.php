@php use App\Support\Site; @endphp
@if ($person->avatar)
    <img src="{{ Site::media($person->avatar) }}" alt="" loading="lazy">
@else
    <span class="avatar" aria-hidden="true">{{ grapheme_substr($person->first_name, 0, 1) }}</span>
@endif
