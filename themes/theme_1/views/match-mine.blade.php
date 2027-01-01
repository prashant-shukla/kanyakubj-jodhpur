@extends('layout.main')
@section('title', __('मेरी प्रोफ़ाइल और रुचियाँ'))
@php use App\Support\Site; use App\Models\MatchProfile; @endphp

@section('main-section')
    <section class="band">
        @include('partials.account-nav')
        <p style="margin-bottom:16px"><a class="link" href="{{ url('account/matrimonial') }}">@svg('heroicon-o-arrow-left', 'ico') {{ __('विवाह संबंध') }}</a></p>
        <div class="head-row">
            <h1>{{ __('मेरी प्रोफ़ाइल और रुचियाँ') }}</h1>
            @if ($profiles->count() < MatchProfile::LIMIT)<a class="btn ghost" href="{{ url('account/matrimonial/new') }}">@svg('heroicon-o-plus', 'ico') {{ __('प्रोफ़ाइल बनाएँ') }}</a>@endif
        </div>
        @forelse ($profiles as $profile)
            <div class="own-match">
                <div>
                    <b>{{ $profile->full_name }}, {{ $profile->age }}</b> <i @class(['tag', 'ok' => $profile->status === 'approved'])>{{ Site::label(MatchProfile::STATUSES[$profile->status]) }}</i>
                    @if ($profile->status === 'declined')<p class="err">{{ __('कारण') }}: {{ $profile->note }}</p>@endif
                </div>
                <div class="acts">
                    <a class="act" href="{{ url("account/matrimonial/{$profile->id}") }}">@svg('heroicon-o-eye', 'ico') {{ __('देखें') }}</a>
                    <a class="act" href="{{ url("account/matrimonial/{$profile->id}/edit") }}">@svg('heroicon-o-pencil-square', 'ico') {{ __('बदलें') }}</a>
                    <form action="{{ url("account/matrimonial/{$profile->id}/change") }}" method="POST">@csrf
                        @if ($profile->status === 'approved')<button class="act" name="action" value="pause">@svg('heroicon-o-eye-slash', 'ico') {{ __('छिपाएँ') }}</button>@endif
                        @if ($profile->status === 'paused')<button class="act" name="action" value="resume">@svg('heroicon-o-eye', 'ico') {{ __('फिर दिखाएँ') }}</button>@endif
                        <button class="act" name="action" value="delete" onclick="return confirm(@js(__('यह प्रोफ़ाइल, फ़ोटो और सभी रुचियाँ हमेशा के लिए हटाएँ?')))">@svg('heroicon-o-trash', 'ico') {{ __('हटाएँ') }}</button>
                    </form>
                </div>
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
                            <small>{{ __(':name के लिए', ['name' => $ours->first_name]) }} · {{ ['accepted' => __('स्वीकार'), 'declined' => __('आगे नहीं बढ़ी')][$interest->status] ?? __('उत्तर बाकी') }}</small></div>
                        @include('partials.match-answer')
                    </div>
                @endforeach
            @endif
        @endforeach
    </section>
@endsection
