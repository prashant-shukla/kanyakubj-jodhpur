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
    @include('partials.title', ['heading' => __('सदस्यता आवेदन पत्र'), 'lead' => __('पहले मुखिया की, फिर परिवार के सदस्यों की जानकारी भरें। स्वीकृति के बाद सदस्य सूची में केवल नाम, फ़ोटो, गोत्र, अस्पद और व्यवसाय दिखेंगे।'), 'image' => 'elder'])
    <section class="band wash register">
        <p style="margin-bottom:20px">{{ __('पहले से पंजीकृत हैं?') }} <a href="{{ url('login') }}">{{ __('लॉगिन करें') }}</a></p>
        @livewire('member-form')
    </section>
@endsection
