@extends('layout.main')
@section('title', $profile->first_name)
@php use App\Support\Site; use App\Models\MatchProfile; use App\Models\MatchReport; use App\Models\Member; @endphp

@section('main-section')
    <section class="band">
        @include('partials.account-nav')
        <p style="margin-bottom:24px"><a class="link" href="{{ url($mine ? 'account/matrimonial/mine' : 'account/matrimonial') }}">@svg('heroicon-o-arrow-left', 'ico') {{ $mine ? __('मेरी प्रोफ़ाइल और रुचियाँ') : __('विवाह संबंध') }}</a></p>
        <div class="split top profile">
            <div class="side">
                <div class="portrait framed">
                    @if ($photo)<a href="{{ url("matrimonial-photo/{$profile->id}/".array_key_first($profile->photos())) }}" target="_blank"><img src="{{ url("matrimonial-photo/{$profile->id}/".array_key_first($profile->photos())) }}" alt="{{ $profile->first_name }}"></a>@else<span class="initial" aria-hidden="true">{{ grapheme_substr($profile->first_name, 0, 1) }}</span>@endif
                </div>
                @if ($photo && count($profile->photos()) > 1)
                    <div class="thumbs">@foreach (array_slice(array_keys($profile->photos()), 1) as $key)<a href="{{ url("matrimonial-photo/{$profile->id}/$key") }}" target="_blank"><img src="{{ url("matrimonial-photo/{$profile->id}/$key") }}" alt="{{ __('फ़ोटो :number', ['number' => $loop->iteration + 1]) }}" loading="lazy"></a>@endforeach</div>
                @endif
                @if ($profile->photos() && ! $photo)<p>@svg('heroicon-o-lock-closed', 'ico') {{ __('फ़ोटो रुचि स्वीकार होने के बाद दिखेगी।') }}</p>@endif
                @unless ($mine)
                    @include('partials.match-mark')
                    @if ($connected)<a class="btn ghost small" href="{{ url("account/matrimonial/{$profile->id}/biodata") }}">@svg('heroicon-o-document-arrow-down', 'ico') {{ __('बायोडाटा PDF') }}</a>@endif
                @endunless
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
                            @if ($interest->message)<p class="quote">{{ $interest->message }}</p>@endif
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
                            <div class="note"><label for="message">{{ __('छोटा संदेश') }} <small>{{ __('(वैकल्पिक)') }}</small></label>
                                <textarea class="select" id="message" name="message" maxlength="300" rows="2" placeholder="{{ __('जैसे: हमें आपकी प्रोफ़ाइल अच्छी लगी। हम बात करना चाहेंगे।') }}">{{ old('message') }}</textarea>
                                @error('message')<p class="err">{{ $message }}</p>@enderror</div>
                            <button class="btn" type="submit">@svg('heroicon-o-heart', 'ico') {{ $free->count() > 1 ? __('रुचि भेजें') : __(':name के लिए रुचि भेजें', ['name' => $free->first()->first_name]) }}</button>
                        </form>
                        @if ($free->contains('gotra', $profile->gotra))<p class="under">{{ __('ध्यान दें: गोत्र समान है।') }}</p>@endif
                    @elseif ($interests->isEmpty())
                        <p class="notice wait">{{ __('रुचि भेजने के लिए पहले अपने परिवार की एक प्रोफ़ाइल बनाएँ और समिति से स्वीकृत करवाएँ।') }}</p>
                    @endif
                @endunless
                @foreach ($mine ? [] : $own as $candidate)
                    @php $ours = $candidate->compare($profile); $theirs = $profile->compare($candidate); $fit = $candidate->matchPercent($profile); @endphp
                    @if ($fit !== null)
                        <div class="fits">
                            <h2>{{ __(':name के साथ :percent% मेल', ['name' => $candidate->first_name, 'percent' => $fit]) }}</h2>
                            <div class="bar" aria-hidden="true"><span style="width:{{ $fit }}%"></span></div>
                            @foreach ([__('आपकी पसंद से') => $ours, __('इस परिवार की पसंद से') => $theirs] as $heading => $checks)
                                @if ($checks)<h3>{{ $heading }}</h3><ul>@foreach ($checks as $label => $ok)<li @class(['yes' => $ok, 'no' => $ok === false])>@svg($ok ? 'heroicon-s-check-circle' : ($ok === false ? 'heroicon-o-x-circle' : 'heroicon-o-question-mark-circle'), 'ico') {{ $label }}<span class="sr">: {{ $ok ? __('मेल') : ($ok === false ? __('मेल नहीं') : __('जानकारी नहीं')) }}</span></li>@endforeach</ul>@endif
                            @endforeach
                        </div>
                    @endif
                    @include('partials.match-gunas')
                @endforeach
                @if ($connected || $mine)
                    <h2 style="margin:8px 0">{{ __('संपर्क और जन्म विवरण') }}</h2>
                    <dl class="record">@foreach ($profile->privateDetails($mine) as $label => $value)<div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>@endforeach</dl>
                    @unless ($mine)
                        <div class="actions" style="margin:18px 0 26px"><a class="btn" href="tel:+91{{ $profile->member->mobile }}">@svg('heroicon-o-phone', 'ico') {{ __('फ़ोन करें') }}</a>
                        <a class="btn ghost" href="{{ url("account/messages/{$profile->member_id}") }}">@svg('heroicon-o-chat-bubble-left-right', 'ico') {{ __('संदेश भेजें') }}</a></div>
                    @endunless
                @endif
                @foreach ($profile->sections() as $heading => $rows)
                    <h2 style="margin:{{ $loop->first ? '8px' : '28px' }} 0 8px">{{ $heading }}</h2>
                    <dl class="record">@foreach ($rows as $label => $value)<div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>@endforeach</dl>
                @endforeach
                @foreach ([__('उम्मीदवार के बारे में') => $profile->about, __('परिवार के बारे में') => $profile->family, __('कैसा जीवनसाथी चाहिए') => $profile->expectations] as $heading => $text)
                    @if ($text)<h2 style="margin:28px 0 6px">{{ $heading }}</h2><p>{!! nl2br(e($text)) !!}</p>@endif
                @endforeach
                @if ($wants = $profile->preferences())
                    <h2 style="margin:28px 0 8px">{{ __('जीवनसाथी की पसंद') }}</h2>
                    <dl class="record">@foreach ($wants as $label => $value)<div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>@endforeach</dl>
                @endif
                @unless ($mine)
                    <p class="notice wait" style="margin-top:28px">@svg('heroicon-o-shield-check', 'ico') <span>{{ __('जानकारी परिवार ने दी है। रिश्ता तय करने से पहले पहचान, शिक्षा, काम और परिवार की जाँच स्वयं करें। कभी पैसे न भेजें।') }}</span></p>
                    @if ($reported)
                        <p class="under">{{ __('आपकी शिकायत समिति के पास है।') }}</p>
                    @else
                        <details class="bio" @if ($errors->hasAny(['reason', 'details'])) open @endif><summary>@svg('heroicon-o-flag', 'ico') {{ __('समिति से शिकायत करें') }}</summary>
                            <form class="checks" action="{{ url("account/matrimonial/{$profile->id}/report") }}" method="POST">@csrf
                                <label for="reason">{{ __('क्या गलत है?') }}</label>
                                <select class="select" id="reason" name="reason" required><option value="">{{ __('चुनें') }}</option>@foreach (MatchReport::REASONS as $key => $text)<option value="{{ $key }}" @selected(old('reason') === $key)>{{ Site::label($text) }}</option>@endforeach</select>
                                <label for="details">{{ __('विवरण') }} {{ __('(वैकल्पिक)') }}</label>
                                <textarea class="select" id="details" name="details" maxlength="500" rows="3">{{ old('details') }}</textarea>
                                <button class="btn small" type="submit">{{ __('समिति को भेजें') }}</button>
                            </form>
                        </details>
                    @endif
                @endunless
            </div>
        </div>
    </section>
@endsection
