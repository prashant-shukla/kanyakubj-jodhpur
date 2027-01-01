@extends('layout.main')
@section('title', __('विवाह संबंध'))
@php use App\Support\Site; use App\Models\MatchProfile; use App\Models\Member; @endphp

@section('main-section')
    <section class="band">
        @include('partials.account-nav')
        @if ($profiles === null)
            <h1 style="margin-bottom:20px">{{ __('विवाह संबंध') }}</h1>
            @include('partials.empty', ['icon' => 'heroicon-o-heart', 'heading' => __('यह सुविधा सशुल्क सदस्यों के लिए है'), 'text' => __('अपने परिवार के लिए विवाह प्रोफ़ाइल बनाएँ, समाज के दूसरे परिवार देखें और रुचि भेजें। हर प्रोफ़ाइल समिति जाँचती है।'), 'link' => 'account/membership', 'label' => __('सदस्यता देखें')])
        @else
            <div class="head-row">
                <h1>{{ __('विवाह संबंध') }}</h1>
                <div class="actions">
                    <a class="btn" href="{{ url('account/matrimonial/mine') }}">{{ __('मेरी प्रोफ़ाइल और रुचियाँ') }} @if ($n = $me->waitingInterests())<span class="count light">{{ $n }}</span>@endif</a>
                    <a class="btn ghost" href="{{ url('account/matrimonial/new') }}">@svg('heroicon-o-plus', 'ico') {{ __('प्रोफ़ाइल बनाएँ') }}</a>
                </div>
            </div>
            @if ($own->isEmpty())<p class="notice wait">@svg('heroicon-o-information-circle', 'ico') {{ __('रुचि भेजने के लिए पहले अपने परिवार की एक प्रोफ़ाइल बनाएँ और समिति से स्वीकृत करवाएँ।') }}</p>@endif
            <form class="filter" action="{{ url('account/matrimonial') }}" role="search" style="margin-bottom:28px">
                @if ($own->count() > 1)
                    <label for="for">{{ __('किसके लिए') }}</label>
                    <select class="select" id="for" name="for">@foreach ($own as $candidate)<option value="{{ $candidate->id }}" @selected($for->is($candidate))>{{ $candidate->first_name }}</option>@endforeach</select>
                @endif
                @if ($own->isEmpty())
                    <label class="sr" for="gender">{{ __('वर या वधू') }}</label>
                    <select class="select" id="gender" name="gender"><option value="">{{ __('वर और वधू') }}</option>@foreach (MatchProfile::GENDERS as $key => $text)<option value="{{ $key }}" @selected($gender === $key)>{{ Site::label($text) }}</option>@endforeach</select>
                @endif
                <label for="min">{{ __('आयु') }}</label>
                <input class="select age" id="min" name="min" type="number" min="18" max="99" value="{{ $min ?: '' }}" placeholder="18">
                <label for="max">{{ __('से') }}</label>
                <input class="select age" id="max" name="max" type="number" min="18" max="99" value="{{ $max ?: '' }}" placeholder="40">
                <label class="sr" for="q">{{ __('शहर, शिक्षा या व्यवसाय') }}</label>
                <input class="select" id="q" name="q" type="search" value="{{ $search }}" placeholder="{{ __('शहर, शिक्षा या व्यवसाय') }}">
                @if ($for)<label class="tick"><input type="checkbox" name="other_gotra" value="1" @checked($skip)> {{ __('समान गोत्र छोड़ें') }}</label>@endif
                <button class="btn" type="submit">{{ __('खोजें') }}</button>
            </form>
            @if ($profiles->isNotEmpty())
                <div class="matches">
                    @foreach ($profiles as $profile)
                        <a class="match" href="{{ url("account/matrimonial/{$profile->id}") }}">
                            @if ($profile->photo && ! $profile->hide_photo)
                                <img src="{{ url("matrimonial-photo/{$profile->id}") }}" alt="" loading="lazy">
                            @else
                                <span class="initial" aria-hidden="true">{{ grapheme_substr($profile->first_name, 0, 1) }}</span>
                            @endif
                            <span class="text">
                                <b>{{ $profile->first_name }}, {{ $profile->age }}</b>
                                <small>{{ collect([$profile->heightLabel(), Site::label(Member::GOTRAS[$profile->gotra] ?? '')])->filter()->implode(' · ') }}</small>
                                <span>{{ $profile->education }}</span><span>{{ $profile->occupation }}</span><span>{{ $profile->city }}</span>
                                @if ($for && $for->gotra === $profile->gotra)<i class="tag">{{ __('समान गोत्र') }}</i>@endif
                            </span>
                        </a>
                    @endforeach
                </div>
                @if ($profiles->hasPages())
                    <nav class="pager" aria-label="{{ __('पृष्ठ') }}">
                        @if ($profiles->previousPageUrl())<a class="btn ghost" href="{{ $profiles->previousPageUrl() }}">{{ __('पिछला') }}</a>@else<span></span>@endif
                        <span>{{ __('पृष्ठ') }} {{ $profiles->currentPage() }} / {{ $profiles->lastPage() }}</span>
                        @if ($profiles->nextPageUrl())<a class="btn ghost" href="{{ $profiles->nextPageUrl() }}">{{ __('अगला') }}</a>@else<span></span>@endif
                    </nav>
                @endif
            @else
                @include('partials.empty', ['icon' => 'heroicon-o-heart', 'heading' => __('अभी कोई प्रोफ़ाइल नहीं मिली'), 'text' => __('खोज बदलकर देखें या कुछ दिन बाद फिर आएँ।')])
            @endif
        @endif
    </section>
@endsection
