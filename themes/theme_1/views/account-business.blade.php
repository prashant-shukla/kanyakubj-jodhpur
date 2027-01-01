@extends('layout.main')
@section('title', __('मेरा व्यापार'))
@php use App\Support\Site; use App\Models\Business; $paid = $me->isPaidMember(); @endphp

@section('main-section')
    <section class="band">
        @include('partials.account-nav')
        <div class="head-row">
            <h1>{{ __('मेरा व्यापार') }}</h1>
            <div class="actions">
                @if ($paid && $businesses->count() < Business::LIMIT)<a class="btn" href="{{ url('account/business/new') }}">@svg('heroicon-o-plus', 'ico') {{ __('व्यापार जोड़ें') }}</a>@endif
                <a class="btn ghost" href="{{ url('business') }}">{{ __('व्यापार सूची देखें') }}</a>
            </div>
        </div>
        @if (! $paid && $businesses->isNotEmpty())
            <p class="notice wait">@svg('heroicon-o-information-circle', 'ico') <span>{{ __('आपकी सशुल्क सदस्यता चालू नहीं है, इसलिए आपका व्यापार सूची में नहीं दिख रहा।') }} <a href="{{ url('account/membership') }}">{{ __('सदस्यता देखें') }}</a></span></p>
        @endif
        @forelse ($businesses as $business)
            <div class="own-match">
                <div>
                    <b>{{ $business->name }}</b> <i @class(['tag', 'ok' => $paid && $business->status === 'approved'])>{{ Site::label(Business::STATUSES[$business->status]) }}</i><br>
                    <small>{{ Site::label(Business::CATEGORIES[$business->category] ?? null) }} · {{ $business->city }}</small>
                    @if ($business->status === 'declined')<p class="err">{{ __('कारण') }}: {{ $business->note }}</p>@endif
                </div>
                <div class="acts">
                    <a class="act" href="{{ url("business/{$business->id}") }}">@svg('heroicon-o-eye', 'ico') {{ __('देखें') }}</a>
                    @if ($paid)<a class="act" href="{{ url("account/business/{$business->id}/edit") }}">@svg('heroicon-o-pencil-square', 'ico') {{ __('बदलें') }}</a>@endif
                    <form action="{{ url("account/business/{$business->id}/change") }}" method="POST">@csrf
                        @if ($business->status === 'approved')<button class="act" name="action" value="pause">@svg('heroicon-o-eye-slash', 'ico') {{ __('छिपाएँ') }}</button>@endif
                        @if ($business->status === 'paused')<button class="act" name="action" value="resume">@svg('heroicon-o-eye', 'ico') {{ __('फिर दिखाएँ') }}</button>@endif
                        <button class="act" name="action" value="delete" onclick="return confirm(@js(__('यह व्यापार और उसकी फ़ोटो हमेशा के लिए हटाएँ?')))">@svg('heroicon-o-trash', 'ico') {{ __('हटाएँ') }}</button>
                    </form>
                </div>
            </div>
        @empty
            @if ($paid)
                @include('partials.empty', ['icon' => 'heroicon-o-building-storefront', 'heading' => __('आपने अभी कोई व्यापार नहीं जोड़ा है'), 'text' => __('अपनी दुकान, सेवा या पेशा जोड़ें ताकि समाज और दूसरे लोग आप तक पहुँच सकें।'), 'link' => 'account/business/new', 'label' => __('व्यापार जोड़ें')])
            @else
                @include('partials.empty', ['icon' => 'heroicon-o-building-storefront', 'heading' => __('यह सुविधा सशुल्क सदस्यों के लिए है'), 'text' => __('सशुल्क सदस्य अपना व्यापार वेबसाइट की सूची में जोड़ सकते हैं, जहाँ उसे कोई भी खोज सकता है।'), 'link' => 'account/membership', 'label' => __('सदस्यता देखें')])
            @endif
        @endforelse
    </section>
@endsection
