@extends('layout.main')
@section('title', __('पासवर्ड बदलें'))
@php $first = $member->usesDefaultPassword(); @endphp

@section('main-section')
    <section class="band wash">
        <div class="narrow">
            <h1>{{ $first ? __('नया पासवर्ड बनाएँ') : __('पासवर्ड बदलें') }}</h1>
            @if ($first)<p>{{ __('आगे बढ़ने से पहले अपना पासवर्ड बदलें, क्योंकि जन्मतिथि का अनुमान कोई भी लगा सकता है।') }}</p>@endif
            <form class="form" action="{{ url('account/password') }}" method="POST">
                @csrf
                <input type="hidden" name="username" value="{{ $member->mobile }}" autocomplete="username">
                @unless ($first)
                    @include('partials.field', ['name' => 'current_password', 'label' => __('वर्तमान पासवर्ड'), 'type' => 'password', 'class' => 'full', 'attrs' => ['autocomplete' => 'current-password']])
                @endunless
                @include('partials.field', ['name' => 'password', 'label' => __('नया पासवर्ड (कम से कम 8 अक्षर)'), 'type' => 'password', 'class' => 'full', 'attrs' => ['autocomplete' => 'new-password', 'minlength' => 8]])
                @include('partials.field', ['name' => 'password_confirmation', 'label' => __('नया पासवर्ड दोबारा लिखें'), 'type' => 'password', 'class' => 'full', 'attrs' => ['autocomplete' => 'new-password', 'minlength' => 8]])
                <button class="btn full" type="submit">{{ __('पासवर्ड सहेजें') }}</button>
            </form>
            @if ($first)
                <form action="{{ url('logout') }}" method="POST">@csrf<button class="btn ghost small" type="submit">{{ __('लॉगआउट') }}</button></form>
            @else
                <p><a class="link" href="{{ url('account') }}">@svg('heroicon-o-arrow-left', 'ico') {{ __('मेरा खाता') }}</a></p>
            @endif
        </div>
    </section>
@endsection
