@extends('layout.main')
@section('title', __('सदस्यता आवेदन'))

@push('styles')
    @filamentStyles
    <link rel="stylesheet" href="{{ asset('css/filament/filament/app.css') }}">
@endpush
@push('scripts')
    @filamentScripts
@endpush

@section('main-section')
    @include('partials.title', ['heading' => __('सदस्यता आवेदन पत्र'), 'lead' => __('पहले मुखिया की, फिर परिवार के सदस्यों की जानकारी भरें। स्वीकृति के बाद वेबसाइट पर सबको केवल नाम, फ़ोटो, गोत्र, अस्पद और व्यवसाय दिखेंगे। लॉगिन किए हुए स्वीकृत सदस्य पता, जन्मदिन और परिवार की जानकारी भी देख सकेंगे; मोबाइल और ब्लड ग्रुप केवल आपकी अनुमति से दिखेंगे।'), 'image' => 'elder'])
    <section class="band wash register">
        <p style="margin-bottom:20px">{{ __('पहले से पंजीकृत हैं?') }} <a href="{{ url('login') }}">{{ __('लॉगिन करें') }}</a></p>
        @livewire('member-form')
        <p style="margin-top:18px">{{ __('आवेदन जमा करके आप इन्हें स्वीकार करते हैं:') }} <a href="{{ url('terms') }}" target="_blank">{{ __('नियम और शर्तें') }}</a>, <a href="{{ url('privacy') }}" target="_blank">{{ __('गोपनीयता नीति') }}</a></p>
    </section>
@endsection
