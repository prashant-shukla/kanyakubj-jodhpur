{{-- Approved businesses of one member --}}
@php $listed = $owner->businesses()->listed()->orderBy('name')->get(); @endphp
@if ($listed->isNotEmpty())
    <h2 style="margin:28px 0 8px">{{ __('व्यापार') }}</h2>
    @foreach ($listed as $business)<p><a class="link" href="{{ url("business/{$business->id}") }}">@svg('heroicon-o-building-storefront', 'ico') {{ $business->name }}</a></p>@endforeach
@endif
