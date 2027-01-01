@extends('layout.main')
@section('title', __('सदस्य लॉगिन'))

@section('main-section')
    <section class="band wash">
        <div class="narrow">
            <h1>{{ __('सदस्य लॉगिन') }}</h1>
            <p>{{ __('पहली बार लॉगिन कर रहे हैं? आपका पासवर्ड आपकी जन्मतिथि है, जैसे 5 मार्च 1980 के लिए 05031980।') }}</p>
            <form class="form" action="{{ url('login') }}" method="POST">
                @csrf
                @include('partials.field', ['name' => 'mobile', 'label' => __('मोबाइल नंबर'), 'type' => 'tel', 'class' => 'full', 'attrs' => ['autocomplete' => 'username', 'inputmode' => 'tel']])
                @include('partials.field', ['name' => 'password', 'label' => __('पासवर्ड'), 'type' => 'password', 'class' => 'full', 'attrs' => ['autocomplete' => 'current-password']])
                <button class="btn full" type="submit">{{ __('लॉगिन करें') }}</button>
            </form>
            <p>{{ __('पासवर्ड भूल गए? समिति से संपर्क करें, वे इसे फिर से आपकी जन्मतिथि पर सेट कर देंगे।') }} <a href="{{ url('contact') }}">{{ __('संपर्क') }}</a></p>
            <p>{{ __('अभी सदस्य नहीं हैं?') }} <a href="{{ url('register') }}">{{ __('सदस्य बनें') }}</a></p>
        </div>
    </section>
@endsection
