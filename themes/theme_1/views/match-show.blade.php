@extends('layout.main')
@section('title', $profile->first_name)
@php use App\Support\Site; use App\Models\MatchProfile; use App\Models\Member; @endphp

@section('main-section')
    <section class="band">
        @include('partials.account-nav')
        <p style="margin-bottom:24px"><a class="link" href="{{ url($mine ? 'account/matrimonial/mine' : 'account/matrimonial') }}">@svg('heroicon-o-arrow-left', 'ico') {{ $mine ? __('मेरी प्रोफ़ाइल और रुचियाँ') : __('विवाह संबंध') }}</a></p>
        <div class="split top profile">
            <div class="side">
                <div class="portrait framed">
                    @if ($photo)<img src="{{ url("matrimonial-photo/{$profile->id}") }}" alt="{{ $profile->first_name }}">@else<span class="initial" aria-hidden="true">{{ grapheme_substr($profile->first_name, 0, 1) }}</span>@endif
                </div>
                @if ($profile->photo && ! $photo)<p>@svg('heroicon-o-lock-closed', 'ico') {{ __('फ़ोटो रुचि स्वीकार होने के बाद दिखेगी।') }}</p>@endif
            </div>
            <div>
                <h1>{{ $connected || $mine ? $profile->full_name : $profile->first_name }}</h1>
                <p class="under">{{ Site::label(MatchProfile::GENDERS[$profile->gender]) }} · {{ __('समिति द्वारा जाँची गई') }}</p>
                @unless ($mine)
                    @foreach ($interests as $interest)
                        <div @class(['notice', 'wait' => $interest->status !== 'accepted'])>
                            <div>
                                @php $ours = $interest->from_id === $profile->id ? $interest->to : $interest->from; $theyAsked = $interest->from_id === $profile->id; @endphp
                                <b>{{ $ours->first_name }}:</b>
                                {{ ['accepted' => __('रुचि स्वीकार हो चुकी है।'), 'declined' => __('यह रुचि आगे नहीं बढ़ी।')][$interest->status] ?? ($theyAsked ? __('इस परिवार ने रुचि भेजी है।') : __('आपकी रुचि उत्तर की प्रतीक्षा में है।')) }}
                            </div>
                            @include('partials.match-answer')
                        </div>
                    @endforeach
                    @php $free = $own->reject(function ($candidate) use ($interests) { return $interests->contains('from_id', $candidate->id) || $interests->contains('to_id', $candidate->id); }); @endphp
                    @if ($free->isNotEmpty())
                        <form class="ask" action="{{ url("account/matrimonial/{$profile->id}/interest") }}" method="POST" style="margin-bottom:20px">
                            @csrf
                            @if ($free->count() > 1)
                                <label for="from">{{ __('किसके लिए') }}</label>
                                <select class="select" id="from" name="from" style="width:auto">@foreach ($free as $candidate)<option value="{{ $candidate->id }}">{{ $candidate->first_name }}</option>@endforeach</select>
                            @else
                                <input type="hidden" name="from" value="{{ $free->first()->id }}">
                            @endif
                            <button class="btn" type="submit">@svg('heroicon-o-heart', 'ico') {{ $free->count() > 1 ? __('रुचि भेजें') : __(':name के लिए रुचि भेजें', ['name' => $free->first()->first_name]) }}</button>
                        </form>
                        @if ($free->contains('gotra', $profile->gotra))<p class="under">{{ __('ध्यान दें: गोत्र समान है।') }}</p>@endif
                    @elseif ($interests->isEmpty())
                        <p class="notice wait">{{ __('रुचि भेजने के लिए पहले अपने परिवार की एक प्रोफ़ाइल बनाएँ और समिति से स्वीकृत करवाएँ।') }}</p>
                    @endif
                @endunless
                @if ($connected || $mine)
                    <h2 style="margin:8px 0">{{ __('संपर्क और जन्म विवरण') }}</h2>
                    <dl class="record">@foreach ($profile->privateDetails($mine) as $label => $value)<div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>@endforeach</dl>
                    @unless ($mine)
                        <div class="actions" style="margin:18px 0 26px"><a class="btn" href="tel:+91{{ $profile->member->mobile }}">@svg('heroicon-o-phone', 'ico') {{ __('फ़ोन करें') }}</a>
                        <a class="btn ghost" href="{{ url("account/messages/{$profile->member_id}") }}">@svg('heroicon-o-chat-bubble-left-right', 'ico') {{ __('संदेश भेजें') }}</a></div>
                    @endunless
                @endif
                <h2 style="margin:8px 0">{{ __('परिचय') }}</h2>
                <dl class="record">@foreach ($profile->openDetails() as $label => $value)<div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>@endforeach</dl>
                @foreach ([__('उम्मीदवार के बारे में') => $profile->about, __('परिवार के बारे में') => $profile->family, __('कैसा जीवनसाथी चाहिए') => $profile->expectations] as $heading => $text)
                    @if ($text)<h2 style="margin:28px 0 6px">{{ $heading }}</h2><p>{!! nl2br(e($text)) !!}</p>@endif
                @endforeach
            </div>
        </div>
    </section>
@endsection
