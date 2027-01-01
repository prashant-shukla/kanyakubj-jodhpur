@extends('layout.main')
@section('title', __('मेरा व्यापार'))
@php use App\Models\Business; $profile = $business; @endphp

@section('main-section')
    <section class="band">
        @include('partials.account-nav')
        <p style="margin-bottom:16px"><a class="link" href="{{ url('account/business') }}">@svg('heroicon-o-arrow-left', 'ico') {{ __('मेरा व्यापार') }}</a></p>
        <h1>{{ $business->exists ? __('व्यापार की जानकारी बदलें') : __('व्यापार जोड़ें') }}</h1>
        <p style="margin-top:8px">{{ __('समिति की स्वीकृति के बाद यह जानकारी वेबसाइट पर सबको दिखेगी। बदलाव करने पर फिर से स्वीकृति लगेगी।') }}</p>
        @if ($errors->any())<p class="notice bad" role="alert" style="margin-top:18px">{{ __('कृपया नीचे बताई गई गलतियाँ ठीक करें।') }}</p>@endif
        <form class="form login-card match-form" action="{{ url($business->exists ? "account/business/{$business->id}/edit" : 'account/business/new') }}" method="POST" enctype="multipart/form-data">
            @csrf
            @include('partials.match-field', ['name' => 'name', 'label' => __('व्यापार या सेवा का नाम'), 'required' => true])
            @include('partials.match-field', ['name' => 'category', 'label' => __('श्रेणी'), 'options' => Business::CATEGORIES, 'required' => true])
            @include('partials.match-field', ['name' => 'about', 'label' => __('आप क्या बेचते या करते हैं'), 'type' => 'textarea', 'class' => 'full', 'required' => true])
            @include('partials.match-field', ['name' => 'city', 'label' => __('शहर'), 'required' => true])
            @include('partials.match-field', ['name' => 'address', 'label' => __('पता')])
            @include('partials.match-field', ['name' => 'phone', 'label' => __('फ़ोन'), 'type' => 'tel', 'required' => true, 'help' => __('यह नंबर सबको दिखेगा।')])
            @include('partials.match-field', ['name' => 'whatsapp', 'label' => 'WhatsApp', 'type' => 'tel', 'help' => __('10 अंक। यह भी सबको दिखेगा।')])
            @include('partials.match-field', ['name' => 'email', 'label' => __('ईमेल'), 'type' => 'email'])
            @include('partials.match-field', ['name' => 'website', 'label' => __('वेबसाइट')])
            @include('partials.match-field', ['name' => 'hours', 'label' => __('खुलने का समय'), 'class' => 'full'])
            <div class="full">
                @if ($business->photo)<img class="match-thumb" src="{{ $business->photoUrl() }}" alt="{{ __('अभी की फ़ोटो') }}">@endif
                <label for="photo">{{ $business->photo ? __('नई फ़ोटो चुनें') : __('फ़ोटो या लोगो चुनें') }} <span class="opt">{{ __('(वैकल्पिक)') }}</span></label>
                <input id="photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp">
                <small>{{ __('JPG, PNG या WebP, अधिकतम 8 MB') }}</small>
                @error('photo')<p class="err">{{ $message }}</p>@enderror
            </div>
            <div class="full checks">
                @if ($business->photo)<label><input type="checkbox" name="remove_photo" value="1"> {{ __('फ़ोटो हटाएँ') }}</label>@endif
                <label><input type="checkbox" name="consent" value="1" required @checked(old('consent'))> {{ __('यह जानकारी सही है और इसे वेबसाइट पर सबको दिखाया जा सकता है।') }}</label>
                @error('consent')<p class="err">{{ $message }}</p>@enderror
            </div>
            <div class="full"><button class="btn" type="submit">{{ __('स्वीकृति के लिए भेजें') }}</button></div>
        </form>
    </section>
@endsection
