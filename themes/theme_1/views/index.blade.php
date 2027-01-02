@extends('layout.main')
@php
    use App\Support\Site;
    $sun = Site::sun();
    // Position of the sun on the arc (a half ellipse 400 wide, 120 high)
    $angle = M_PI * (1 - $sun['progress']);
    $sunX = 220 + 200 * cos($angle);
    $sunY = 140 - 120 * sin($angle);
@endphp

@section('main-section')
    <section class="hero band">
        <div class="copy">
            <h1>{{ __('कान्यकुब्ज ब्राह्मण समाज, जोधपुर') }}</h1>
            <p class="lead">{{ __('हमारा समाज सौहार्द्र को बढ़ावा देने, विरासत को संरक्षित करने और सदियों से चले आ रहे ज्ञान से भावी पीढ़ियों को सशक्त बनाने का प्रयास करता है।') }}</p>
            <div class="actions on-dark" style="background:none;color:inherit">
                <a class="btn gold" href="{{ url('register') }}">{{ __('सदस्य बनें') }}</a>
                <a class="btn ghost" href="{{ url('events') }}">{{ __('कार्यक्रम देखें') }}</a>
            </div>
            <p class="reg">{{ __('राजस्थान सार्वजनिक प्रन्यास अधि. 1959 (1959 का 42) के अधीन सहायक आयुक्त, जोधपुर द्वारा रजि. नं. 01 / 93') }}</p>
        </div>
        <div class="window">
            <div class="frame"><img class="view" src="{{ asset('theme_1/img/ghat.webp') }}" alt="" width="1500" height="1000" fetchpriority="high"></div>
            <img class="figure" src="{{ asset('theme_1/img/parshuram.webp') }}?v=2" alt="{{ __('भगवान परशुराम') }}" width="583" height="428">
        </div>
    </section>

    <nav class="quick" aria-label="{{ __('मुख्य सेवाएँ') }}">
        <a href="{{ url('register') }}">@svg('heroicon-o-user-plus') {{ __('सदस्य बनें') }}</a>
        <a href="{{ url('members-details') }}">@svg('heroicon-o-users') {{ __('सदस्य सूची') }}</a>
        <a href="{{ url('events') }}">@svg('heroicon-o-calendar-days') {{ __('कार्यक्रम') }}</a>
        <a href="{{ url('festivals') }}">@svg('heroicon-o-sparkles') {{ __('व्रत-त्योहार') }}</a>
        <a href="{{ url('gallery') }}">@svg('heroicon-o-photo') {{ __('गैलरी') }}</a>
        <button type="button" data-open="donate">@svg('heroicon-o-heart') {{ __('दान करें') }}</button>
    </nav>

    <section class="today" aria-label="{{ __('आज') }}">
        <div class="sun">
            @php $daytime = Site::daytime($sun['sunrise'], $sun['sunset']); @endphp
            <div class="top">
                <div>
                    <h2>{{ __('जोधपुर में आज, :date', ['date' => Site::now()->translatedFormat('l, j F Y')]) }}</h2>
                    <p>{{ __('विक्रम संवत') }} {{ App\Support\Panchang::tithi(Site::now())['samvat'] }}, {{ __('दिनमान') }} {{ $daytime['length'] }}</p>
                </div>
                <svg viewBox="0 0 440 150" role="img" aria-label="{{ __('आकाश में सूर्य की वर्तमान स्थिति, दिनमान :length', ['length' => $daytime['length']]) }}">
                    <path d="M20 140A200 120 0 0 1 420 140" fill="none" stroke="currentColor" stroke-width="6" stroke-dasharray="6 15" stroke-linecap="round" />
                    <path d="M0 140H440" stroke="currentColor" stroke-width="5" />
                    <circle cx="{{ round($sunX, 1) }}" cy="{{ round($sunY, 1) }}" r="30" fill="var(--primary)" stroke="#fff" stroke-width="8" />
                </svg>
            </div>
            <dl>
                <div><dt>{{ __('सूर्योदय') }}</dt><dd>{{ Site::clock($sun['sunrise']) }}</dd></div>
                <div><dt>{{ __('सूर्यास्त') }}</dt><dd>{{ Site::clock($sun['sunset']) }}</dd></div>
                <div><dt>{{ __('अभिजित मुहूर्त') }}</dt><dd>{{ $daytime['abhijit'] ?? __('बुधवार को नहीं') }}</dd></div>
                <div><dt>{{ __('राहु काल') }}</dt><dd>{{ $daytime['rahu'] }}</dd></div>
            </dl>
        </div>
        @include('partials.tithi')
    </section>

    <section class="thought band tight">
        @if ($quote)
            <h2>{{ __('आज का विचार') }}</h2>
            @php [$saying, $meaning] = $quote->parts(); @endphp
            <blockquote>{{ $saying }}</blockquote>
            @if ($meaning)<p class="meaning">{{ __('अर्थ') }}: {{ $meaning }}</p>@endif
            <p>{{ $quote->author }}</p>
        @else
            <h2>{{ __('हमारे मूल्य') }}</h2>
            <blockquote>{{ __('धर्म, सेवा और समरसता') }}</blockquote>
            <p>{{ __('धार्मिकता, सेवा और एकता के पोषित मूल्य।') }}</p>
        @endif
    </section>

    @if ($photos->isNotEmpty())
        <section class="band">
            <div class="head row">
                <h2>{{ __('हाल की तस्वीरें') }}</h2>
                <a class="link" href="{{ url('gallery') }}">{{ __('पूरी गैलरी') }} @svg('heroicon-o-arrow-right', 'ico')</a>
            </div>
            <div class="photo-row">
                @foreach ($photos as $photo)
                    <a href="{{ Site::media($photo) }}" data-lightbox><img src="{{ Site::media($photo) }}" alt="{{ __('कार्यक्रम की फ़ोटो') }} {{ $loop->iteration }}" loading="lazy"></a>
                @endforeach
            </div>
            @include('partials.lightbox')
        </section>
    @endif

    @if ($achievers->isNotEmpty())
        <section class="band">
            <div class="head row">
                <div>
                    <h2>{{ __('गौरव पल') }}</h2>
                    <p>{{ __('हमें इन पर गर्व है') }}</p>
                </div>
                <a class="link" href="{{ url('achievers') }}">{{ __('सभी उपलब्धियाँ') }} @svg('heroicon-o-arrow-right', 'ico')</a>
            </div>
            <div class="people people-rect people-office people-home">
                @foreach ($achievers as $achiever)
                    <article class="person">
                        @include('partials.portrait', ['path' => $achiever->image, 'name' => $achiever->name])
                        <h3>{{ $achiever->name }}</h3>
                        <p class="role">{{ collect([$achiever->field, $achiever->year])->filter()->implode(', ') }}</p>
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    <section class="band wash">
        <div class="split">
            <div class="prose">
                <h2>{{ __('स्वागत है आपके अपने समाज में') }}</h2>
                <p>{{ __('कान्यकुब्ज ब्राह्मण समाज सामाजिक, शैक्षणिक और सांस्कृतिक पहलों के माध्यम से आपसी सहयोग और धर्म, सेवा और समरसता (धार्मिकता, सेवा और एकता) के पोषित मूल्यों को बनाए रखने का प्रयास करता है।') }}</p>
                <ul class="works">
                    <li>@svg('heroicon-o-sun') <div><h3>{{ __('पर्यावरण बचाएँ') }}</h3><p>{{ __('पर्यावरण की रक्षा, ऊर्जा संरक्षण और जैव विविधता के लिए काम।') }}</p></div></li>
                    <li>@svg('heroicon-o-user-group') <div><h3>{{ __('समुदायों को सशक्त बनाना') }}</h3><p>{{ __('शिक्षा, संसाधन और सहयोग, ताकि हर परिवार आगे बढ़ सके।') }}</p></div></li>
                    <li>@svg('heroicon-o-light-bulb') <div><h3>{{ __('नवाचार को बढ़ावा') }}</h3><p>{{ __('पारंपरिक ज्ञान के साथ नए विचारों और तकनीक को अपनाना।') }}</p></div></li>
                </ul>
                <p><a class="link" href="{{ url('about') }}">{{ __('समाज की कहानी पढ़ें') }} @svg('heroicon-o-arrow-right', 'ico')</a></p>
            </div>
            <img class="arch" src="{{ asset('theme_1/img/mission-heritage.webp') }}" alt="{{ __('मंदिर के आँगन में अध्ययन और पूजा करते लोग') }}" loading="lazy">
        </div>
    </section>

    @if ($testimonials->isNotEmpty())
        <section class="band wash">
            <div class="head"><h2>{{ __('सदस्यों के विचार') }}</h2></div>
            <div class="voices" tabindex="0" role="region" aria-label="{{ __('सदस्यों के विचार') }}">
                @foreach ($testimonials as $testimonial)
                    <figure>
                        <blockquote>{{ $testimonial->message }}</blockquote>
                        <figcaption>
                            @if ($testimonial->image)
                                <img src="{{ Site::media($testimonial->image) }}" alt="" loading="lazy">
                            @else
                                <span class="avatar" aria-hidden="true">{{ grapheme_substr($testimonial->name, 0, 1) }}</span>
                            @endif
                            <span><b>{{ $testimonial->name }}</b><br><small>{{ $testimonial->post }}</small></span>
                        </figcaption>
                    </figure>
                @endforeach
            </div>
        </section>
    @endif

    <section class="band sun" id="donate-now">
        <div class="split">
            <div>
                <h2 style="font-size:clamp(1.65rem,3vw,2.4rem)">{{ __('हमारे उद्देश्य का समर्थन करें') }}</h2>
                <p style="margin-top:14px;max-width:36em">{{ setting('community.donation_text') ?: __('आपका दान आध्यात्मिक विकास को बढ़ावा देने, पवित्र स्थानों को बनाए रखने और हमारे प्रिय मूल्यों को आगे बढ़ाने में महत्वपूर्ण भूमिका निभाता है।') }}</p>
            </div>
            <div class="bank">@include('partials.bank')</div>
        </div>
    </section>
@endsection
