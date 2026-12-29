@extends('layout.main')
@section('title', __('गौरव पल'))

@section('main-section')
    @include('partials.title', ['heading' => __('हमें इन पर गर्व है'), 'lead' => __('शिक्षा, सेवा, खेल और कला में समाज का नाम रोशन करने वाले सदस्य।'), 'image' => 'mission-innovation'])

    <section class="band">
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
            @include('partials.empty', ['icon' => 'heroicon-o-trophy', 'heading' => __('उपलब्धियाँ जल्द जोड़ी जाएँगी'), 'text' => __('क्या आपके परिवार में किसी ने विशेष उपलब्धि पाई है? हमें बताएँ।'), 'link' => 'contact', 'label' => __('हमें बताएँ')])
        @endif
    </section>
@endsection
