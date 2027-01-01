@extends('layout.main')
@section('title', __('मेरी प्रोफ़ाइल और रुचियाँ'))
@php use App\Support\Site; use App\Models\MatchProfile; @endphp

@section('main-section')
    <section class="band">
        @include('partials.account-nav')
        <h1 style="margin-bottom:16px">{{ __('मेरी प्रोफ़ाइल और रुचियाँ') }}</h1>
        @include('partials.match-nav', ['at' => 'mine'])
        @forelse ($profiles as $profile)
            <div class="own-match">
                <div>
                    <b>{{ $profile->full_name }}, {{ $profile->age }}</b> <i @class(['tag', 'ok' => $profile->status === 'approved'])>{{ Site::label(MatchProfile::STATUSES[$profile->status]) }}</i>
                    @if ($profile->status === 'declined')<p class="err">{{ __('कारण') }}: {{ $profile->note }}</p>@endif
                    <p><small>{{ __(':views परिवारों ने देखी', ['views' => $profile->views]) }} · {{ __(':saves ने सहेजी', ['saves' => $profile->saves]) }} · {{ __(':percent% पूरी', ['percent' => $profile->completeness()]) }}</small></p>
                    @if ($profile->status !== 'settled' && $profile->missing())<p><small>{{ __('यह जोड़ना बाकी है') }}: {{ implode(', ', $profile->missing()) }}</small></p>@endif
                </div>
                <div class="acts">
                    <a class="act" href="{{ url("account/matrimonial/{$profile->id}") }}">@svg('heroicon-o-eye', 'ico') {{ __('देखें') }}</a>
                    <a class="act" href="{{ url("account/matrimonial/{$profile->id}/edit") }}">@svg('heroicon-o-pencil-square', 'ico') {{ __('बदलें') }}</a>
                    <form action="{{ url("account/matrimonial/{$profile->id}/change") }}" method="POST">@csrf
                        @if ($profile->status === 'approved')<button class="act" name="action" value="pause">@svg('heroicon-o-eye-slash', 'ico') {{ __('छिपाएँ') }}</button>@endif
                        @if (in_array($profile->status, ['paused', 'settled'], true))<button class="act" name="action" value="resume">@svg('heroicon-o-eye', 'ico') {{ __('फिर दिखाएँ') }}</button>@endif
                        @if (in_array($profile->status, ['approved', 'paused'], true))<button class="act" name="action" value="settled" onclick="return confirm(@js(__('रिश्ता तय हो गया? प्रोफ़ाइल छिप जाएगी और बिना उत्तर की रुचियाँ हट जाएँगी।')))">@svg('heroicon-o-check-badge', 'ico') {{ __('रिश्ता तय हुआ') }}</button>@endif
                        <button class="act" name="action" value="delete" onclick="return confirm(@js(__('यह प्रोफ़ाइल, फ़ोटो और सभी रुचियाँ हमेशा के लिए हटाएँ?')))">@svg('heroicon-o-trash', 'ico') {{ __('हटाएँ') }}</button>
                    </form>
                </div>
                <details class="bio"><summary>@svg('heroicon-o-document-arrow-down', 'ico') {{ __('बायोडाटा PDF') }}</summary>
                    <form class="checks" action="{{ url("account/matrimonial/{$profile->id}/biodata") }}">
                        @if ($profile->photo)<label><input type="checkbox" name="photo" value="1" checked> {{ __('फ़ोटो के साथ') }}</label>@endif
                        <label><input type="checkbox" name="contact" value="1"> {{ __('मोबाइल नंबर के साथ') }}</label>
                        @if ($profile->relation === 'self')<p>{{ __('सुरक्षा के लिए आपकी जन्मतिथि और मोबाइल नंबर एक साथ नहीं छपते।') }}</p>@endif
                        <p>{{ __('PDF में पूरा नाम और जन्म विवरण होता है। जिसे भेजेंगे, वह इसे आगे भी भेज सकता है।') }}</p>
                        <button class="btn small" type="submit">{{ __('डाउनलोड करें') }}</button>
                    </form>
                </details>
            </div>
        @empty
            @include('partials.empty', ['icon' => 'heroicon-o-heart', 'heading' => __('अभी कोई प्रोफ़ाइल नहीं है'), 'text' => __('अपने लिए या परिवार के किसी सदस्य के लिए प्रोफ़ाइल बनाएँ।')])
        @endforelse
        @foreach ([[__('मिली हुई रुचियाँ'), $received, true], [__('भेजी हुई रुचियाँ'), $sent, false]] as [$heading, $list, $theyAsked])
            @if ($list->isNotEmpty())
                <h2 style="margin:36px 0 6px">{{ $heading }}</h2>
                @foreach ($list as $interest)
                    @php $other = $theyAsked ? $interest->from : $interest->to; $ours = $theyAsked ? $interest->to : $interest->from; @endphp
                    <div class="own-match">
                        <div><a href="{{ url("account/matrimonial/{$other->id}") }}"><b>{{ $interest->status === 'accepted' ? $other->full_name : $other->first_name }}, {{ $other->age }}</b></a> · {{ $other->city }}<br>
                            <small>{{ __(':name के लिए', ['name' => $ours->first_name]) }} · {{ ['accepted' => __('स्वीकार'), 'declined' => __('आगे नहीं बढ़ी')][$interest->status] ?? __('उत्तर बाकी') }}</small>
                            @if ($interest->message)<p class="quote">{{ $interest->message }}</p>@endif</div>
                        @include('partials.match-answer')
                    </div>
                @endforeach
            @endif
        @endforeach
    </section>
@endsection
