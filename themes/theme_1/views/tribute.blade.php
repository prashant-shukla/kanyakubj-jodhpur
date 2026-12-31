@extends('layout.main')
@section('title', __('श्रद्धांजलि'))
@php
    use App\Support\Site;
    $span = fn ($t) => $t->d_o_b ? substr($t->d_o_b, 0, 4).' – '.substr($t->d_o_d, 0, 4) : substr($t->d_o_d, 0, 4);
@endphp

@section('main-section')
    @include('partials.title', ['heading' => __('श्रद्धांजलि'), 'lead' => __('उन प्रियजनों की स्मृति में जिन्होंने हमारे समाज को दिशा दी।'), 'image' => 'dusk'])

    <section class="band quiet">
        @if (session('success'))
            <p class="notice" role="status">@svg('heroicon-o-check-circle', 'ico') {{ session('success') }}</p>
        @endif
        @if ($tributes->isNotEmpty())
            <div class="head row">
                <h2>{{ __('स्मृति वर्ष') }} {{ $selectedYear }}</h2>
                @if ($years->count() > 1)
                    <form class="filter" action="{{ url('tribute') }}">
                        <label for="year">{{ __('वर्ष चुनें') }}</label>
                        <select class="select" id="year" name="year" data-submit>
                            @foreach ($years as $year)
                                <option @selected($year == $selectedYear)>{{ $year }}</option>
                            @endforeach
                        </select>
                    </form>
                @endif
            </div>
            <div class="people people-rect people-office">
                @foreach ($tributes as $tribute)
                    @php $photo = $tribute->image ? Site::media($tribute->image) : null; @endphp
                    <article class="person">
                        @if ($photo)
                            <a href="{{ $photo }}" data-lightbox>
                                @include('partials.portrait', ['path' => $tribute->image, 'name' => $tribute->name])
                            </a>
                        @else
                            @include('partials.portrait', ['path' => $tribute->image, 'name' => $tribute->name])
                        @endif
                        <button class="tribute-caption" type="button" data-open="tribute" data-set-t_name="{{ $tribute->name }}" data-set-t_dates="{{ $tribute->d_o_b ? Site::date($tribute->d_o_b).' – ' : '' }}{{ Site::date($tribute->d_o_d) }}" data-set-t_text="{{ $tribute->description }}" data-set-t_image="{{ $photo }}">
                            <h3>{{ $tribute->name }}</h3>
                            <p>{{ $span($tribute) }}</p>
                        </button>
                    </article>
                @endforeach
            </div>
            @if ($tributes->contains(fn ($tribute) => filled($tribute->image)))
                @include('partials.lightbox')
            @endif
        @else
            @include('partials.empty', ['icon' => 'heroicon-o-heart', 'heading' => __('अभी कोई श्रद्धांजलि दर्ज नहीं है'), 'text' => __('नीचे दिए फ़ॉर्म से अपने प्रियजन की स्मृति साझा करें।')])
        @endif
    </section>

    <section class="band wash">
        <div class="split top">
            <div>
                <h2>{{ __('श्रद्धांजलि प्रस्तुत करें') }}</h2>
                <p style="margin:10px 0 26px">{{ __('आइए, हम उन लोगों का सम्मान करें जिन्होंने हमारे समुदाय पर प्रभाव डाला है।') }}</p>
                <form class="form panel" action="{{ url('tribute') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    @include('partials.field', ['name' => 'name', 'label' => __('दिवंगत का पूरा नाम'), 'class' => 'full'])
                    @include('partials.field', ['name' => 'd_o_b', 'label' => __('जन्म तिथि'), 'type' => 'date', 'attrs' => ['max' => today()->toDateString()]])
                    @include('partials.field', ['name' => 'd_o_d', 'label' => __('निधन की तिथि'), 'type' => 'date', 'attrs' => ['max' => today()->toDateString()]])
                    @include('partials.field', ['name' => 'image', 'label' => __('फ़ोटो (JPG या PNG, अधिकतम 2 MB)'), 'type' => 'file', 'class' => 'full', 'attrs' => ['accept' => 'image/jpeg,image/png,image/gif']])
                    @include('partials.field', ['name' => 'description', 'label' => __('संक्षिप्त विवरण'), 'type' => 'textarea', 'class' => 'full'])
                    <button class="btn full" type="submit">{{ __('श्रद्धांजलि प्रस्तुत करें') }}</button>
                </form>
            </div>
            <img class="arch" src="{{ asset('theme_1/img/diyas.webp') }}" alt="{{ __('मिट्टी के दीये') }}" loading="lazy">
        </div>
    </section>

    <dialog id="tribute" aria-labelledby="tribute-name">
        <div class="bar">
            <h3 id="tribute-name" data-field="t_name"></h3>
            <button class="x" type="button" data-close>@svg('heroicon-o-x-mark', 'ico')<span class="sr">{{ __('बंद करें') }}</span></button>
        </div>
        <div class="body tribute-view">
            <img data-field="t_image" alt="" hidden>
            <div>
                <p style="color:var(--muted);margin-bottom:10px" data-field="t_dates"></p>
                <p data-field="t_text" style="white-space:pre-line"></p>
            </div>
        </div>
    </dialog>
@endsection
