@extends('layout.main')
@section('title', __('विवाह प्रोफ़ाइल'))
@php use App\Models\MatchProfile; use App\Models\Member; @endphp

@section('main-section')
    <section class="band">
        @include('partials.account-nav')
        <p style="margin-bottom:16px"><a class="link" href="{{ url('account/matrimonial/mine') }}">@svg('heroicon-o-arrow-left', 'ico') {{ __('मेरी प्रोफ़ाइल और रुचियाँ') }}</a></p>
        <h1>{{ $profile->exists ? __('प्रोफ़ाइल बदलें') : __('नई विवाह प्रोफ़ाइल') }}</h1>
        <p style="margin-top:8px">{{ __('समिति की स्वीकृति के बाद यह केवल सशुल्क सदस्यों को दिखेगी। उपनाम, जन्म विवरण और मोबाइल नंबर तभी दिखेंगे जब दोनों परिवार रुचि स्वीकार करें।') }}</p>
        @if ($errors->any())<p class="notice bad" role="alert" style="margin-top:18px">{{ __('कृपया नीचे बताई गई गलतियाँ ठीक करें।') }}</p>@endif
        <form class="form login-card match-form" action="{{ url($profile->exists ? "account/matrimonial/{$profile->id}/edit" : 'account/matrimonial/new') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <h2 class="full">{{ __('उम्मीदवार') }}</h2>
            @include('partials.match-field', ['name' => 'relation', 'label' => __('आपसे रिश्ता'), 'options' => MatchProfile::RELATIONS, 'required' => true])
            @include('partials.match-field', ['name' => 'gender', 'label' => __('वर या वधू'), 'options' => MatchProfile::GENDERS, 'required' => true])
            @include('partials.match-field', ['name' => 'first_name', 'label' => __('पहला नाम'), 'required' => true])
            @include('partials.match-field', ['name' => 'last_name', 'label' => __('उपनाम'), 'required' => true])
            @include('partials.match-field', ['name' => 'dob', 'label' => __('जन्मतिथि'), 'type' => 'date', 'required' => true, 'help' => __('दूसरों को केवल आयु दिखेगी।')])
            @include('partials.match-field', ['name' => 'birth_time', 'label' => __('जन्म समय'), 'type' => 'time'])
            @include('partials.match-field', ['name' => 'birth_place', 'label' => __('जन्म स्थान')])
            @include('partials.match-field', ['name' => 'height', 'label' => __('कद'), 'options' => MatchProfile::heights()])
            @include('partials.match-field', ['name' => 'marital_status', 'label' => __('वैवाहिक स्थिति'), 'options' => MatchProfile::MARITAL, 'required' => true])
            @include('partials.match-field', ['name' => 'gotra', 'label' => __('गोत्र'), 'options' => Member::GOTRAS, 'required' => true])
            @include('partials.match-field', ['name' => 'manglik', 'label' => __('मांगलिक'), 'options' => MatchProfile::MANGLIK])
            @include('partials.match-field', ['name' => 'city', 'label' => __('शहर'), 'required' => true])
            <h2 class="full">{{ __('शिक्षा और परिवार') }}</h2>
            @include('partials.match-field', ['name' => 'education', 'label' => __('शिक्षा'), 'required' => true])
            @include('partials.match-field', ['name' => 'occupation', 'label' => __('व्यवसाय'), 'required' => true])
            @include('partials.match-field', ['name' => 'income', 'label' => __('वार्षिक आय')])
            @include('partials.match-field', ['name' => 'about', 'label' => __('उम्मीदवार के बारे में'), 'type' => 'textarea', 'class' => 'full'])
            @include('partials.match-field', ['name' => 'family', 'label' => __('परिवार के बारे में'), 'type' => 'textarea', 'class' => 'full'])
            @include('partials.match-field', ['name' => 'expectations', 'label' => __('कैसा जीवनसाथी चाहिए'), 'type' => 'textarea', 'class' => 'full'])
            <h2 class="full">{{ __('फ़ोटो') }}</h2>
            <div class="full">
                @if ($profile->photo)<img class="match-thumb" src="{{ url("matrimonial-photo/{$profile->id}") }}?v={{ substr(md5($profile->photo), 0, 8) }}" alt="{{ __('अभी की फ़ोटो') }}">@endif
                <label for="photo">{{ $profile->photo ? __('नई फ़ोटो चुनें') : __('फ़ोटो चुनें') }} <span class="opt">{{ __('(वैकल्पिक)') }}</span></label>
                <input id="photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp">
                <small>{{ __('JPG, PNG या WebP, अधिकतम 8 MB') }}</small>
                @error('photo')<p class="err">{{ $message }}</p>@enderror
            </div>
            <div class="full checks">
                @if ($profile->photo)<label><input type="checkbox" name="remove_photo" value="1"> {{ __('फ़ोटो हटाएँ') }}</label>@endif
                <label><input type="checkbox" name="hide_photo" value="1" @checked($errors->any() ? old('hide_photo') : $profile->hide_photo)> {{ __('फ़ोटो केवल रुचि स्वीकार होने के बाद दिखाएँ') }}</label>
                <label><input type="checkbox" name="consent" value="1" required @checked(old('consent'))> {{ __('उम्मीदवार ने यह जानकारी और फ़ोटो देने की सहमति दी है।') }}</label>
                @error('consent')<p class="err">{{ $message }}</p>@enderror
            </div>
            <div class="full"><button class="btn" type="submit">{{ __('स्वीकृति के लिए भेजें') }}</button></div>
        </form>
    </section>
@endsection
