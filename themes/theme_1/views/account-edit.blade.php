@extends('layout.main')
@section('title', __('जानकारी बदलें'))

@push('styles')
    @filamentStyles
    <link rel="stylesheet" href="{{ asset('css/filament/filament/app.css') }}">
@endpush
@push('scripts')
    @filamentScripts
@endpush

@section('main-section')
    <section class="band wash register">
        @include('partials.account-nav')
        <h1>{{ __('जानकारी बदलें') }}</h1>
        <p style="margin:8px 0 24px">{{ __('जो बदलना हो उसे बदलकर अनुरोध भेजें। समिति की स्वीकृति तक आपकी पुरानी जानकारी ही रहेगी। मोबाइल नंबर बदलने पर लॉगिन भी नए नंबर से होगा।') }}</p>
        @livewire('profile-form')
    </section>
@endsection
