@extends('layout.main')
@section('title', __('पासवर्ड बदलें'))
@php $first = $member->usesDefaultPassword(); @endphp

@section('main-section')
    <section class="band">
        {{-- Until the first password is set, every other tab leads back here --}}
        @unless ($first) @include('partials.account-nav') @endunless
        <h1>{{ $first ? __('नया पासवर्ड बनाएँ') : __('पासवर्ड बदलें') }}</h1>
        <p style="margin-top:8px">{{ $first ? __('आगे बढ़ने से पहले अपना पासवर्ड बदलें, क्योंकि जन्मतिथि का अनुमान कोई भी लगा सकता है।') : __('अगली बार अपने मोबाइल नंबर और नए पासवर्ड से लॉगिन करें।') }}</p>
        <form class="form login-card panel" action="{{ url('account/password') }}" method="POST">
            @csrf
            <input type="hidden" name="username" value="{{ $member->mobile }}" autocomplete="username">
            @unless ($first)
                @include('partials.field', ['name' => 'current_password', 'label' => __('वर्तमान पासवर्ड'), 'type' => 'password', 'class' => 'full', 'attrs' => ['autocomplete' => 'current-password']])
            @endunless
            @include('partials.field', ['name' => 'password', 'label' => __('नया पासवर्ड (कम से कम 8 अक्षर)'), 'type' => 'password', 'class' => 'full', 'attrs' => ['autocomplete' => 'new-password', 'minlength' => 8]])
            @include('partials.field', ['name' => 'password_confirmation', 'label' => __('नया पासवर्ड दोबारा लिखें'), 'type' => 'password', 'class' => 'full', 'attrs' => ['autocomplete' => 'new-password', 'minlength' => 8]])
            <div class="full"><button class="btn" type="submit">@svg('heroicon-o-lock-closed', 'ico') {{ __('पासवर्ड सहेजें') }}</button></div>
        </form>
        @if ($first)
            <form action="{{ url('logout') }}" method="POST" style="margin-top:20px">@csrf<button class="btn ghost small" type="submit">{{ __('लॉगआउट') }}</button></form>
        @endif
    </section>
@endsection
