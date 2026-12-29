@php
    use App\Support\Panchang;
    use App\Support\Site;
    $now = Site::now();
    $tithi = Panchang::tithi($now);
    $moon = Panchang::moon($now, config('samaj.latitude'), config('samaj.longitude'));
    $day = ($tithi['number'] - 1) % 15 + 1;
    $next = \App\Support\Festivals::upcoming()[0] ?? null;
    $before = $tithi['number'] > 15 ? 180 : 0;
@endphp
<div class="night">
    <h2>{{ __('वर्तमान तिथि') }}</h2>
    <div class="now">
        <svg class="moon" viewBox="-54 -54 108 108" role="img" aria-label="{{ __('चंद्रमा का :percent प्रतिशत भाग प्रकाशित', ['percent' => $tithi['lit']]) }}">
            <circle r="50" fill="#fff" fill-opacity=".12" />
            <clipPath id="moon-lit"><path d="{{ Panchang::litPath($tithi['angle'], 50) }}" /></clipPath>
            <g clip-path="url(#moon-lit)">
                <circle r="50" fill="#fbf0d4" />
                <g fill="#dcc893" fill-opacity=".6">
                    <circle cx="-17" cy="-19" r="14" /><circle cx="10" cy="-23" r="9" /><circle cx="24" cy="-7" r="8" />
                    <circle cx="-29" cy="7" r="11" /><circle cx="-8" cy="20" r="7" /><circle cx="19" cy="25" r="5" />
                </g>
            </g>
        </svg>
        <div>
            <p class="name">{{ Site::term("{$tithi['month']} {$tithi['paksha']} {$tithi['name']}") }}</p>
            <p>{{ __(':time तक, फिर :next', ['time' => Site::clock($tithi['ends']), 'next' => Site::term($tithi['next'])]) }}</p>
        </div>
    </div>
    {{-- The 15 tithis of this paksha, today's ringed --}}
    <svg class="paksha" viewBox="0 0 440 36" aria-hidden="true">
        @for ($i = 1; $i <= 15; $i++)
            <g transform="translate({{ 17 + ($i - 1) * 29 }} 18)">
                @if ($i === $day)<circle r="15.5" fill="none" stroke="var(--secondary)" stroke-width="2.5" />@endif
                <circle r="10" fill="#fff" fill-opacity=".16" />
                <path d="{{ Panchang::litPath($before + $i * 12, 10) }}" fill="#fbf0d4" @if ($i !== $day) fill-opacity=".7" @endif />
            </g>
        @endfor
    </svg>
    <dl>
        @foreach ([__('चंद्रोदय') => $moon['rise'], __('चंद्रास्त') => $moon['set']] as $label => $time)
            <div>
                <dt>{{ $label }}{{ $time && ! $time->isSameDay($now) ? ', '.$time->translatedFormat('j F') : '' }}</dt>
                <dd>{{ Site::clock($time, false) }}</dd>
            </div>
        @endforeach
    </dl>
    @if ($next)
        <a class="coming" href="{{ url('festivals') }}"><span>{{ $next['date']->isSameDay($now) ? __('आज') : $next['date']->translatedFormat('j F') }}: <b>{{ Site::term($next['name']) }}</b></span> @svg('heroicon-o-arrow-right', 'ico')<span class="sr">{{ __('सभी व्रत और त्योहार देखें') }}</span></a>
    @endif
</div>
