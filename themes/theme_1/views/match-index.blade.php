@extends('layout.main')
@section('title', __('विवाह संबंध'))
@php use App\Support\Site; use App\Support\Gunas; use App\Models\MatchProfile; use App\Models\Member; @endphp

@section('main-section')
    <section class="band">
        @include('partials.account-nav')
        @if ($profiles === null)
            <h1 style="margin-bottom:20px">{{ __('विवाह संबंध') }}</h1>
            @include('partials.empty', ['icon' => 'heroicon-o-heart', 'heading' => __('यह सुविधा सशुल्क सदस्यों के लिए है'), 'text' => __('अपने परिवार के लिए विवाह प्रोफ़ाइल बनाएँ, समाज के दूसरे परिवार देखें और रुचि भेजें। हर प्रोफ़ाइल समिति जाँचती है।'), 'link' => 'account/membership', 'label' => __('सदस्यता देखें')])
        @else
            <h1 style="margin-bottom:16px">{{ __('विवाह संबंध') }}</h1>
            @include('partials.match-nav', ['at' => $f['list'] ?: 'all'])
            @if ($own->isEmpty())<p class="notice wait">@svg('heroicon-o-information-circle', 'ico') {{ __('रुचि भेजने के लिए पहले अपने परिवार की एक प्रोफ़ाइल बनाएँ और समिति से स्वीकृत करवाएँ।') }}</p>
            @elseif (! $f['list'] && ! $for->preferences())<p class="notice wait">@svg('heroicon-o-light-bulb', 'ico') <span>{{ __(':name के लिए कैसा जीवनसाथी चाहिए, यह भरें। तब सबसे मेल खाती प्रोफ़ाइल पहले दिखेंगी।', ['name' => $for->first_name]) }} <a href="{{ url("account/matrimonial/{$for->id}/edit") }}#partner">{{ __('पसंद भरें') }}</a></span></p>
            @elseif (! $f['list'] && ! $for->star())<p class="notice wait">@svg('heroicon-o-sparkles', 'ico') <span>{{ __(':name की राशि और नक्षत्र भरें, तब 36 गुणों का मिलान दिखेगा।', ['name' => $for->first_name]) }} <a href="{{ url("account/matrimonial/{$for->id}/edit") }}#kundali">{{ __('अभी भरें') }}</a></span></p>@endif
            @if (! $f['list'])
            <form class="match-search" action="{{ url('account/matrimonial') }}" role="search">
                <div class="filter">
                    @if ($own->count() > 1)
                        <label for="for">{{ __('किसके लिए') }}</label>
                        <select class="select" id="for" name="for">@foreach ($own as $candidate)<option value="{{ $candidate->id }}" @selected($for->is($candidate))>{{ $candidate->first_name }}</option>@endforeach</select>
                    @endif
                    @if ($own->isEmpty())
                        <label class="sr" for="gender">{{ __('वर या वधू') }}</label>
                        <select class="select" id="gender" name="gender"><option value="">{{ __('वर और वधू') }}</option>@foreach (MatchProfile::GENDERS as $key => $text)<option value="{{ $key }}" @selected($f['gender'] === $key)>{{ Site::label($text) }}</option>@endforeach</select>
                    @endif
                    <label for="min">{{ __('आयु') }}</label>
                    <input class="select age" id="min" name="min" type="number" min="18" max="99" value="{{ $f['min'] ?: '' }}" placeholder="18">
                    <label for="max">{{ __('से') }}</label>
                    <input class="select age" id="max" name="max" type="number" min="18" max="99" value="{{ $f['max'] ?: '' }}" placeholder="40">
                    <label class="sr" for="q">{{ __('शहर, शिक्षा या व्यवसाय') }}</label>
                    <input class="select" id="q" name="q" type="search" value="{{ $f['q'] }}" placeholder="{{ __('शहर, शिक्षा या व्यवसाय') }}">
                    <label class="sr" for="sort">{{ __('क्रम') }}</label>
                    <select class="select" id="sort" name="sort">@foreach (['best' => __('सबसे मेल खाती पहले'), 'guna' => __('अधिक गुण पहले'), 'new' => __('नई पहले'), 'young' => __('कम आयु पहले'), 'old' => __('अधिक आयु पहले')] as $key => $text)<option value="{{ $key }}" @selected($f['sort'] === $key)>{{ $text }}</option>@endforeach</select>
                    <button class="btn" type="submit">{{ __('खोजें') }}</button>
                </div>
                <details @if ($more) open @endif>
                    <summary>@svg('heroicon-o-adjustments-horizontal', 'ico') {{ __('और विकल्प') }}</summary>
                    <div class="more">
                        @foreach ([
                            'tall' => [__('कम से कम कद'), MatchProfile::heights()], 'short' => [__('अधिकतम कद'), MatchProfile::heights()], 'level' => [__('कम से कम शिक्षा'), MatchProfile::EDUCATION],
                            'work' => [__('काम का प्रकार'), MatchProfile::WORK], 'marital' => [__('वैवाहिक स्थिति'), MatchProfile::MARITAL], 'manglik' => [__('मांगलिक'), MatchProfile::MANGLIK], 'diet' => [__('खान-पान'), MatchProfile::DIET],
                        ] as $name => [$label, $options])
                            <div><label for="{{ $name }}">{{ $label }}</label>
                            <select class="select" id="{{ $name }}" name="{{ $name }}"><option value="">{{ __('कोई भी') }}</option>@foreach ($options as $key => $text)<option value="{{ $key }}" @selected($f[$name] === (string) $key)>{{ Site::label($text) }}</option>@endforeach</select></div>
                        @endforeach
                        @if ($for)<label class="tick"><input type="checkbox" name="other_gotra" value="1" @checked($f['other_gotra'])> {{ __('समान गोत्र छोड़ें') }}</label>@endif
                        <label class="tick"><input type="checkbox" name="photo" value="1" @checked($f['photo'])> {{ __('केवल फ़ोटो वाली') }}</label>
                        @if ($for?->star())<label class="tick"><input type="checkbox" name="guna" value="1" @checked($f['guna'])> {{ __('18 या अधिक गुण') }}</label>@endif
                    </div>
                </details>
            </form>
            @endif
            <p class="under">{{ __('कुल प्रोफ़ाइल: :count', ['count' => $profiles->total()]) }}
                @if (! $f['list'] && $skipped) · <a href="{{ url('account/matrimonial?list=skipped') }}">{{ __('छिपाई हुई देखें (:count)', ['count' => $skipped]) }}</a>@endif
                @if (! $f['list'] && array_diff_key(request()->query(), ['page' => 1, 'lang' => 1])) · <a href="{{ url('account/matrimonial') }}">{{ __('खोज साफ़ करें') }}</a>@endif</p>
            @if ($profiles->isNotEmpty())
                <div class="matches">
                    @foreach ($profiles as $profile)
                        <article class="match card">
                            <a href="{{ url("account/matrimonial/{$profile->id}") }}">
                                <span class="pic">
                                    @if ($profile->photo && ! $profile->hide_photo)
                                        <img src="{{ url("matrimonial-photo/{$profile->id}") }}" alt="" loading="lazy">
                                    @else
                                        <span class="initial" aria-hidden="true">{{ grapheme_substr($profile->first_name, 0, 1) }}</span>
                                        @if ($profile->photo)<small class="lock">@svg('heroicon-s-lock-closed', 'ico') {{ __('फ़ोटो निजी') }}</small>@endif
                                    @endif
                                    @if (($fit = $percent[$profile->id]) !== null)<i @class(['fit', 'high' => $fit >= 75])>{{ __(':percent% मेल', ['percent' => $fit]) }}</i>@endif
                                </span>
                                <span class="text">
                                    <b>{{ $profile->first_name }}, {{ $profile->age }}</b>
                                    <small>{{ collect([$profile->heightLabel(), Site::label(Member::GOTRAS[$profile->gotra] ?? '')])->filter()->implode(' · ') }}</small>
                                    <span>@svg('heroicon-o-academic-cap', 'ico') {{ $profile->education }}</span><span>@svg('heroicon-o-briefcase', 'ico') {{ $profile->occupation }}</span><span>@svg('heroicon-o-map-pin', 'ico') {{ $profile->city }}</span>
                                    @if (($points = $gunas[$profile->id]) !== null)<span>@svg('heroicon-o-sparkles', 'ico') {{ __('गुण: :points / 36', ['points' => Gunas::show($points)]) }}</span>@endif
                                    @if ($for && $for->gotra === $profile->gotra)<i class="tag">{{ __('समान गोत्र') }}</i>@endif
                                </span>
                            </a>
                            @include('partials.match-mark', ['mark' => $marks[$profile->id] ?? null])
                        </article>
                    @endforeach
                </div>
                @if ($profiles->hasPages())
                    <nav class="pager" aria-label="{{ __('पृष्ठ') }}">
                        @if ($profiles->previousPageUrl())<a class="btn ghost" href="{{ $profiles->previousPageUrl() }}">{{ __('पिछला') }}</a>@else<span></span>@endif
                        <span>{{ __('पृष्ठ') }} {{ $profiles->currentPage() }} / {{ $profiles->lastPage() }}</span>
                        @if ($profiles->nextPageUrl())<a class="btn ghost" href="{{ $profiles->nextPageUrl() }}">{{ __('अगला') }}</a>@else<span></span>@endif
                    </nav>
                @endif
            @else
                @include('partials.empty', ['icon' => 'heroicon-o-heart', 'heading' => $f['list'] === 'saved' ? __('अभी कोई प्रोफ़ाइल सहेजी नहीं है') : __('अभी कोई प्रोफ़ाइल नहीं मिली'), 'text' => $f['list'] === 'saved' ? __('पसंद आई प्रोफ़ाइल पर "सहेजें" दबाएँ। दूसरे परिवार को नाम नहीं बताया जाता।') : __('खोज बदलकर देखें या कुछ दिन बाद फिर आएँ।')])
            @endif
        @endif
    </section>
@endsection
