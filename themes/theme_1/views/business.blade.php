@extends('layout.main')
@section('title', $business->name)
@php use App\Support\Site; use App\Models\Business; @endphp

@section('main-section')
    <section class="band">
        <p style="margin-bottom:24px"><a class="link" href="{{ url($mine ? 'account/business' : 'business') }}">@svg('heroicon-o-arrow-left', 'ico') {{ $mine ? __('मेरा व्यापार') : __('व्यापार सूची') }}</a></p>
        @if ($mine && $business->status !== 'approved')<p class="notice wait">@svg('heroicon-o-information-circle', 'ico') {{ Site::label(Business::STATUSES[$business->status]) }}. {{ __('यह पृष्ठ अभी केवल आपको दिख रहा है।') }}</p>@endif
        <div class="split top profile">
            <div class="side">
                <div class="portrait framed">
                    @if ($business->photo)<img src="{{ $business->photoUrl() }}" alt="{{ $business->name }}">@else<span class="initial" aria-hidden="true">{{ grapheme_substr($business->name, 0, 1) }}</span>@endif
                </div>
            </div>
            <div>
                <h1>{{ $business->name }}</h1>
                <p class="under">{{ Site::label(Business::CATEGORIES[$business->category] ?? null) }} · {{ $business->city }}</p>
                <p>{!! nl2br(e($business->about)) !!}</p>
                <div class="actions" style="margin:22px 0">
                    <a class="btn" href="tel:{{ $business->dialNumber() }}">@svg('heroicon-o-phone', 'ico') {{ __('फ़ोन करें') }}</a>
                    @if ($business->whatsapp)<a class="btn ghost" href="https://wa.me/91{{ $business->whatsapp }}" target="_blank" rel="noopener noreferrer">WhatsApp</a>@endif
                    @if ($business->website)<a class="btn ghost" href="{{ $business->website }}" target="_blank" rel="noopener noreferrer nofollow ugc">@svg('heroicon-o-globe-alt', 'ico') {{ __('वेबसाइट') }}</a>@endif
                    @if ($business->address)<a class="btn ghost" href="https://www.google.com/maps/search/?api=1&query={{ urlencode("{$business->name}, {$business->address}, {$business->city}") }}" target="_blank" rel="noopener noreferrer">@svg('heroicon-o-map-pin', 'ico') {{ __('नक्शा') }}</a>@endif
                </div>
                <dl class="record">
                    @foreach (array_filter([__('फ़ोन') => $business->phone, __('ईमेल') => $business->email, __('समय') => $business->hours, __('पता') => $business->address]) as $label => $value)
                        <div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>
                    @endforeach
                    <div><dt>{{ __('संचालक सदस्य') }}</dt><dd><a href="{{ url("members-detail/{$business->member_id}") }}">{{ $business->member->full_name }}</a> <span class="verified">@svg('heroicon-s-check-badge', 'ico')</span></dd></div>
                </dl>
                <p style="margin-top:18px"><small>{{ __('यह जानकारी सदस्य ने दी है। लेन-देन से पहले स्वयं जाँच लें; समाज इसकी गारंटी नहीं देता।') }}</small></p>
            </div>
        </div>
    </section>
@endsection
