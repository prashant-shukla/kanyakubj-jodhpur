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
            <img class="figure" src="{{ asset('theme_1/img/parshuram.webp') }}" alt="{{ __('भगवान परशुराम') }}" width="583" height="428">
        </div>
    </section>

    <section class="today" aria-label="{{ __('आज') }}">
        <div class="sun">
            <h2>{{ __('जोधपुर में आज, :date', ['date' => Site::now()->translatedFormat('l, j F Y')]) }}</h2>
            <p>{{ __('विक्रम संवत') }} {{ App\Support\Panchang::tithi(Site::now())['samvat'] }}</p>
            @php $daytime = Site::daytime($sun['sunrise'], $sun['sunset']); @endphp
            <svg viewBox="0 0 440 150" role="img" aria-label="{{ __('आकाश में सूर्य की वर्तमान स्थिति, दिनमान :length', ['length' => $daytime['length']]) }}">
                <text x="220" y="82">{{ __('दिनमान') }}</text>
                <text x="220" y="112" class="length">{{ $daytime['length'] }}</text>
                <path d="M20 140A200 120 0 0 1 420 140" fill="none" stroke="currentColor" stroke-width="2" stroke-dasharray="3 7" stroke-linecap="round" />
                <path d="M0 140H440" stroke="currentColor" stroke-width="2" />
                <circle cx="{{ round($sunX, 1) }}" cy="{{ round($sunY, 1) }}" r="17" fill="var(--primary)" stroke="#fff" stroke-width="4" />
            </svg>
            <dl>
                <div><dt>{{ __('सूर्योदय') }}</dt><dd>{{ Site::clock($sun['sunrise']) }}</dd></div>
                <div><dt>{{ __('सूर्यास्त') }}</dt><dd>{{ Site::clock($sun['sunset']) }}</dd></div>
            </dl>
            <dl class="timings">
                <div><dt>{{ __('अभिजित मुहूर्त') }}</dt><dd>{{ $daytime['abhijit'] ?? __('बुधवार को नहीं') }}</dd></div>
                <div><dt>{{ __('राहु काल') }}</dt><dd>{{ $daytime['rahu'] }}</dd></div>
            </dl>
        </div>
        @include('partials.tithi')
    </section>

    <section class="thought band tight">
        @if ($quote)
            <h2>{{ __('आज का विचार') }}</h2>
            <blockquote>{{ $quote->quote }}</blockquote>
            <p>{{ $quote->author }}</p>
        @else
            <h2>{{ __('हमारे मूल्य') }}</h2>
            <blockquote>{{ __('धर्म, सेवा और समरसता') }}</blockquote>
            <p>{{ __('धार्मिकता, सेवा और एकता के पोषित मूल्य।') }}</p>
        @endif
    </section>

    @if ($events->isNotEmpty())
        <section class="band">
            <div class="head row">
                <h2>{{ __('आगामी कार्यक्रम') }}</h2>
                <a class="link" href="{{ url('events') }}">{{ __('सभी कार्यक्रम') }} @svg('heroicon-o-arrow-right', 'ico')</a>
            </div>
            <div class="events">
                @foreach ($events as $event)
                    <article class="event">
                        @include('partials.event-date')
                        <div>
                            <h3>{{ $event->title }}</h3>
                            @include('partials.event-facts')
                            <a class="btn ghost" href="{{ url('events') }}">{{ __('विवरण और पंजीकरण') }}</a>
                        </div>
                        @if ($event->image)<img src="{{ Site::media($event->image) }}" alt="" loading="lazy">@endif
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
                <p>{{ __('हमारे साथ जुड़ें क्योंकि हम वर्तमान के अवसरों और भविष्य के वादे को अपनाते हुए अपने अतीत का सम्मान कर रहे हैं। आइए, हम सब मिलकर अपने समुदाय के संबंधों को मजबूत करें और इसके सभी सदस्यों की समृद्धि और भलाई के लिए प्रयास करें।') }}</p>
                <p style="margin-top:20px"><a class="link" href="{{ url('about') }}">{{ __('समाज की कहानी पढ़ें') }} @svg('heroicon-o-arrow-right', 'ico')</a></p>
            </div>
            <img class="arch" src="{{ asset('theme_1/img/mission-heritage.webp') }}" alt="{{ __('मंदिर के आँगन में अध्ययन और पूजा करते लोग') }}" loading="lazy">
        </div>
    </section>

    <section class="band">
        <div class="split top">
            <div class="head" style="margin:0">
                <h2>{{ __('हमारा उद्देश्य: धार्मिक, नैतिक और आध्यात्मिक विकास') }}</h2>
            </div>
            <div></div>
        </div>
        <div class="split top" style="margin-top:28px;grid-template-columns:repeat(auto-fit,minmax(min(100%,340px),1fr))">
            <div class="prose">
                <p>{{ __('कान्यकुब्ज ब्राह्मणों की सांस्कृतिक और धार्मिक धरोहर अद्वितीय है, जो वैदिक परंपराओं और विद्वानों की गतिविधियों से गहराई से जुड़ी हुई है। सदियों से, वे भारत के विभिन्न क्षेत्रों में पुजारियों, विद्वानों और सलाहकारों की भूमिका निभाते आ रहे हैं। उनके योगदान का दायरा दर्शन, खगोल विज्ञान, भाषा विज्ञान और धार्मिक ग्रंथों के अध्ययन तक फैला हुआ है।') }}</p>
                <p>{{ __('प्राचीन काल में, कान्यकुब्ज शहर शिक्षा और संस्कृति का एक प्रमुख केंद्र था। यह अपने विद्वानों और बुद्धिजीवियों के लिए प्रसिद्ध था, जो भारतीय उपमहाद्वीप के कोने-कोने से छात्रों और शिक्षकों को आकर्षित करता था। कान्यकुब्ज ब्राह्मणों ने ज्ञान के संरक्षण और प्रसार में महत्वपूर्ण भूमिका निभाते हुए, इन बौद्धिक गतिविधियों से गहरा संबंध बनाया।') }}</p>
            </div>
            <div class="prose">
                <p>{{ __('कई अन्य ब्राह्मण समुदायों की तरह, कान्यकुब्ज ब्राह्मणों ने समय के साथ रीति-रिवाजों और प्रथाओं में क्षेत्रीय विविधताओं को अपनाते हुए एक अद्वितीय सांस्कृतिक पहचान विकसित की है। वे धार्मिक और सामाजिक क्षेत्रों में प्रभावशाली बने हुए हैं, पारंपरिक अनुष्ठानों का पालन करते हैं और शैक्षणिक संस्थानों में सक्रिय भूमिका निभाते हैं।') }}</p>
                <p>{{ __('यह महत्वपूर्ण है कि हम समझें कि कान्यकुब्ज ब्राह्मणों का इतिहास और योगदान भारतीय इतिहास की विस्तृत कथा का एक अभिन्न हिस्सा है, जो उपमहाद्वीप की सांस्कृतिक और बौद्धिक विविधता को उजागर करता है।') }}</p>
            </div>
        </div>
    </section>

    <section class="band on-dark">
        <div class="head">
            <h2>{{ __('हमारे विशेष कार्य') }}</h2>
            <p>{{ __('हमारा मिशन नवीन समाधानों को लागू करके, समुदायों को सशक्त बनाकर, तथा आने वाली पीढ़ियों के लिए हमारे ग्रह को संरक्षित करके एक टिकाऊ और समावेशी भविष्य का निर्माण करना है।') }}</p>
        </div>
        <div class="three">
            <article>
                <img src="{{ asset('theme_1/img/mission-nature.webp') }}" alt="" loading="lazy">
                <h3>{{ __('पर्यावरण बचाएँ') }}</h3>
                <p>{{ __('हम अपने पूर्वजों की विद्वता का सम्मान करते हुए, पर्यावरण की रक्षा, ऊर्जा संरक्षण, और जैव विविधता को सुरक्षित करने के लिए पर्यावरण-अनुकूल उपायों को लागू करने के लिए प्रतिबद्ध हैं, ताकि आने वाली पीढ़ियों के लिए एक स्थायी और सुरक्षित भविष्य सुनिश्चित किया जा सके।') }}</p>
            </article>
            <article>
                <img src="{{ asset('theme_1/img/gathering.webp') }}" alt="" loading="lazy">
                <h3>{{ __('समुदायों को सशक्त बनाना') }}</h3>
                <p>{{ __('इसके साथ ही, हम समुदायों को सशक्त करने और उन्हें शिक्षा, संसाधनों और पहल का समर्थन प्रदान करने के लिए कार्यरत हैं, ताकि लोग अपने पूर्ण क्षमता तक पहुंच सकें और समृद्ध जीवन जी सकें। नवाचार हमारे मिशन का केंद्र है, हम रचनात्मक समाधान और नई प्रौद्योगिकियों को अपनाकर सभी के लिए एक उज्जवल और अधिक जुड़ा हुआ भविष्य बनाने की दिशा में काम कर रहे हैं।') }}</p>
            </article>
            <article>
                <img src="{{ asset('theme_1/img/mission-innovation.webp') }}" alt="" loading="lazy">
                <h3>{{ __('नवाचार को बढ़ावा') }}</h3>
                <p>{{ __('हमारा मिशन धार्मिक, नैतिक, आध्यात्मिक विकास और पर्यावरण संरक्षण को बढ़ावा देना है। हम कान्यकुब्ज ब्राह्मणों की समृद्ध सांस्कृतिक धरोहर को संरक्षित करने के साथ-साथ वेदिक परंपराओं से जुड़ाव को मजबूत करना चाहते हैं। साथ ही, हम दर्शनशास्त्र, खगोल विज्ञान, भाषा विज्ञान और धार्मिक ग्रंथों के अध्ययन को प्रोत्साहित करते हुए, एक ऐसे समुदाय का निर्माण कर रहे हैं जो पारंपरिक ज्ञान और नवाचार को अपनाता है।') }}</p>
            </article>
        </div>
    </section>

    @if ($photos->isNotEmpty())
        <section class="band">
            <div class="head row">
                <h2>{{ __('हाल की तस्वीरें') }}</h2>
                <a class="link" href="{{ url('gallery') }}">{{ __('पूरी गैलरी') }} @svg('heroicon-o-arrow-right', 'ico')</a>
            </div>
            <div class="mosaic">
                @foreach ($photos as $photo)
                    <a href="{{ Site::media($photo) }}" data-lightbox><img src="{{ Site::media($photo) }}" alt="{{ __('कार्यक्रम की फ़ोटो') }} {{ $loop->iteration }}" loading="lazy"></a>
                @endforeach
            </div>
            @include('partials.lightbox')
        </section>
    @endif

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
