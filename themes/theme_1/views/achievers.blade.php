@extends('layout.main')
@section('title', __('गौरव पल'))

@section('main-section')
    @include('partials.title', ['heading' => __('हमें इन पर गर्व है'), 'lead' => __('शिक्षा, सेवा, खेल और कला में समाज का नाम रोशन करने वाले सदस्य।'), 'image' => 'mission-innovation'])

    <section class="band">
        @if (session('success'))
            <p class="notice" role="status">@svg('heroicon-o-check-circle', 'ico') {{ session('success') }}</p>
        @endif
        @if ($achievers->isNotEmpty())
            <div class="head row">
                <h2>{{ __('वर्ष') }} {{ $selectedYear }}</h2>
                @if ($years->count() > 1)
                    <form class="filter" action="{{ url('achievers') }}">
                        <label for="year">{{ __('वर्ष चुनें') }}</label>
                        <select class="select" id="year" name="year" data-submit>
                            @foreach ($years as $year)
                                <option @selected($year == $selectedYear)>{{ $year }}</option>
                            @endforeach
                        </select>
                    </form>
                @endif
            </div>
            <div class="people">
                @foreach ($achievers as $achiever)
                    <article class="person">
                        @include('partials.portrait', ['path' => $achiever->image, 'name' => $achiever->name])
                        <h3>{{ $achiever->name }}</h3>
                        <p class="role">{{ $achiever->field }}</p>
                        <p>{{ $achiever->description }}</p>
                    </article>
                @endforeach
            </div>
        @else
            @include('partials.empty', ['icon' => 'heroicon-o-trophy', 'heading' => __('उपलब्धियाँ जल्द जोड़ी जाएँगी'), 'text' => __('नीचे दिए फ़ॉर्म से समाज की उपलब्धि साझा करें।')])
        @endif
    </section>

    <section class="band wash">
        <div class="split top">
            <div>
                <h2>{{ __('उपलब्धि प्रस्तुत करें') }}</h2>
                <p style="margin:10px 0 26px">{{ __('समाज का नाम रोशन करने वाली उपलब्धि हमें भेजें। समिति की समीक्षा के बाद यह वेबसाइट पर दिखेगी।') }}</p>
                <form class="form panel" action="{{ url('achievers') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    @include('partials.field', ['name' => 'name', 'label' => __('पूरा नाम'), 'class' => 'full'])
                    @include('partials.field', ['name' => 'field', 'label' => __('क्षेत्र (शिक्षा, खेल, कला आदि)')])
                    @include('partials.field', ['name' => 'year', 'label' => __('उपलब्धि का वर्ष'), 'type' => 'number', 'attrs' => ['min' => 1950, 'max' => 2100]])
                    @include('partials.field', ['name' => 'image', 'label' => __('फ़ोटो (JPG या PNG, अधिकतम 2 MB)'), 'type' => 'file', 'class' => 'full', 'attrs' => ['accept' => 'image/jpeg,image/png,image/gif']])
                    @include('partials.field', ['name' => 'description', 'label' => __('उपलब्धि का विवरण'), 'type' => 'textarea', 'class' => 'full'])
                    <button class="btn full" type="submit">{{ __('उपलब्धि प्रस्तुत करें') }}</button>
                </form>
            </div>
            <img class="arch" src="{{ asset('theme_1/img/mission-innovation.webp') }}" alt="" loading="lazy">
        </div>
    </section>
@endsection
