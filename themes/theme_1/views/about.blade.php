@extends('layout.main')
@section('title', __('परिचय'))
@php use App\Support\Site; @endphp

@section('main-section')
    @include('partials.title', ['heading' => __('हमारी कहानी'), 'lead' => __('कान्यकुब्ज ब्राह्मणों की उत्पत्ति, इतिहास और परंपरा।'), 'image' => 'ghat'])

    <section class="band">
        <div class="split top">
            <div class="prose">
                @include('partials.story-'.app()->getLocale())
            </div>
            <div class="stack">
                <img src="{{ asset('theme_1/img/mission-heritage.webp') }}" alt="{{ __('मंदिर के आँगन में अध्ययन और पूजा करते लोग') }}" loading="lazy">
                <img src="{{ asset('theme_1/img/blessing.webp') }}" alt="{{ __('पगड़ी और माला पहने मुस्कुराते बुज़ुर्ग') }}" loading="lazy">
                <img src="{{ asset('theme_1/img/elder.webp') }}" alt="{{ __('उत्सव में गेंदे की माला पहने बुज़ुर्ग') }}" loading="lazy">
            </div>
        </div>
    </section>

    <section class="band on-dark">
        <div class="three">
            <article>
                <h3>{{ __('मिशन') }}</h3>
                <p>{{ __('हमारा मिशन साझा संस्कृति, सहयोग, और सकारात्मक प्रभाव के माध्यम से हमारे समुदाय को एकजुट और सशक्त बनाना है।') }}</p>
            </article>
            <article>
                <h3>{{ __('दृष्टि') }}</h3>
                <p>{{ __('हमारी दृष्टि एक जीवंत समुदाय बनाने की है, जहाँ प्रत्येक सदस्य को मूल्यवान समझा जाता है और उभरने का अवसर मिलता है, जिससे नवाचार और विकास को बढ़ावा मिलता है।') }}</p>
            </article>
            <article>
                <h3>{{ __('मूल मूल्य') }}</h3>
                <p>{{ __('हम समावेशिता, सम्मान, और आपसी समर्थन के प्रति प्रतिबद्ध हैं। हमारे मूल मूल्य हमारे इंटरैक्शन और निर्णयों को मार्गदर्शित करते हैं, यह सुनिश्चित करते हुए कि हमारा समुदाय सकारात्मक और सहायक वातावरण में विकसित हो।') }}</p>
            </article>
        </div>
    </section>

    @if ($impactsByYear->isNotEmpty())
        <section class="band">
            <div class="head">
                <h2>{{ __('सामाजिक गतिविधियाँ') }}</h2>
                <p>{{ __('उन महत्वपूर्ण उपलब्धियों और पहलों के बारे में जानें जिनका हमारे समुदाय पर सकारात्मक प्रभाव पड़ा है।') }}</p>
            </div>
            @foreach ($impactsByYear as $year => $impacts)
                <div class="year">
                    <h3>{{ $year }}</h3>
                    <ul>
                        @foreach ($impacts as $impact)
                            <li>
                                @if ($impact->image)<img src="{{ Site::media($impact->image) }}" alt="" loading="lazy">@endif
                                <h3>{{ $impact->title }}</h3>
                                <p>{{ $impact->description }}</p>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </section>
    @endif

    @if ($historical_photos->isNotEmpty())
        <section class="band wash">
            <div class="head">
                <h2>{{ __('ऐतिहासिक तस्वीरें') }}</h2>
                <p>{{ __('महत्वपूर्ण घटनाओं और मील के पत्थरों को प्रदर्शित करने वाली ऐतिहासिक तस्वीरों का एक कोलाज।') }}</p>
            </div>
            <div class="photos">
                @foreach ($historical_photos as $photo)
                    <a href="{{ Site::media($photo->image) }}" data-lightbox><img src="{{ Site::media($photo->image) }}" alt="{{ __('ऐतिहासिक फ़ोटो') }} {{ $loop->iteration }}" loading="lazy"></a>
                @endforeach
            </div>
            @include('partials.lightbox')
        </section>
    @endif
@endsection
