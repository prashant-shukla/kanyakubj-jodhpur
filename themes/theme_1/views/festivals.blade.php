@extends('layout.main')
@section('title', __('व्रत और त्योहार'))
@php use App\Support\Site; @endphp

@section('main-section')
    @include('partials.title', ['heading' => __('व्रत और त्योहार'), 'lead' => __('जोधपुर के सूर्योदय और चंद्रोदय के अनुसार अगले बारह महीनों की तिथियाँ।'), 'image' => 'diyas'])

    @if ($next->isNotEmpty())
        @php
            $first = $next->first();
            $wait = (int) Site::now()->startOfDay()->diffInDays($first['date']);
        @endphp
        <section class="next-day" aria-label="{{ __('अगला पर्व') }}">
            <div class="date"><b>{{ $first['date']->day }}</b>{{ $first['date']->translatedFormat('F') }}</div>
            <div>
                <p class="wait">{{ match ($wait) { 0 => __('आज'), 1 => __('कल'), default => __(':count दिन बाद', ['count' => $wait]) } }}, {{ $first['date']->translatedFormat('l') }}</p>
                <h2>{{ $next->map(fn ($day) => Site::term($day['name']))->implode(' '.__('और').' ') }}</h2>
                <p>{{ __($first['note']) }}</p>
            </div>
            @if ($first['number'])@include('partials.phase', ['number' => $first['number']])@endif
        </section>
    @endif

    <section class="band">
        <nav class="tabs" aria-label="{{ __('सूची चुनें') }}">
            @foreach (['' => __('सभी'), 'festival' => __('त्योहार'), 'vrat' => __('व्रत')] as $key => $label)
                <a href="{{ url('festivals').($key ? "?type=$key" : '') }}" @if ((string) $type === $key) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>

        @foreach ($months as $dates)
            <section class="month">
                <h2>{{ $dates->first()->first()['date']->translatedFormat('F') }} <small>{{ $dates->first()->first()['date']->year }}</small></h2>
                <ol>
                    @foreach ($dates as $items)
                        @php $date = $items->first()['date']; @endphp
                        <li>
                            <time datetime="{{ $date->toDateString() }}"><b>{{ $date->day }}</b>{{ $date->translatedFormat('l') }}</time>
                            <div>
                                @foreach ($items as $item)
                                    <div class="observance {{ $item['type'] }}">
                                        <h3>{{ Site::term($item['name']) }}</h3>
                                        <p>{{ __($item['note']) }}</p>
                                        @if ($item['tithi'])
                                            <p class="when">{{ Site::term($item['tithi']) }}: {{ __(':from से :to तक', ['from' => Site::clock($item['starts']), 'to' => Site::clock($item['ends'])]) }}</p>
                                        @elseif ($item['starts'])
                                            <p class="when">{{ __('संक्रांति का समय') }}: {{ Site::clock($item['starts']) }}</p>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                            @if ($items->first()['number'])@include('partials.phase', ['number' => $items->first()['number']])@endif
                        </li>
                    @endforeach
                </ol>
            </section>
        @endforeach

        <p class="fine">{{ __('ये तिथियाँ गणना से निकाली गई हैं। परंपरा और पंचांग के अनुसार कुछ पर्व एक दिन आगे या पीछे हो सकते हैं। व्रत या पूजा से पहले अपने पंडित जी या पंचांग से पुष्टि कर लें।') }}</p>
    </section>
@endsection
