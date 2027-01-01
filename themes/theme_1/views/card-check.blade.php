@extends('layout.main')
@section('title', __('सदस्यता की जाँच'))
@php
    use App\Support\Site;
    $paid = $member->isPaidMember();
    $ended = ! $paid && $member->membership_plan === 'annual' ? Site::date($member->membership_until) : null;
@endphp

@section('main-section')
    <section class="band">
        <div class="card-check">
            @if (! $member->is_active)
                <p class="result bad">@svg('heroicon-o-x-circle', 'ico') {{ __('यह कार्ड मान्य नहीं है') }}</p>
                <div class="body"><p>{{ __('इस कार्ड की सदस्यता अभी स्वीकृत नहीं है। जानकारी के लिए समाज से संपर्क करें।') }}</p></div>
            @else
                @if ($paid)
                    <p class="result">@svg('heroicon-o-check-circle', 'ico') {{ __('सदस्यता मान्य है') }}</p>
                @else
                    <p class="result unpaid">@svg('heroicon-o-exclamation-circle', 'ico') {{ __('सशुल्क सदस्यता चालू नहीं है') }}</p>
                @endif
                <div class="body">
                    @if ($member->avatar)<img class="face" src="{{ Site::media($member->avatar) }}" alt="">@else<span class="initial" aria-hidden="true">{{ grapheme_substr($member->first_name, 0, 1) }}</span>@endif
                    <h1>{{ $member->full_name }}</h1>
                    <dl class="record">
                        <div><dt>{{ __('सदस्य आईडी') }}</dt><dd translate="no">{{ $member->member_no }}</dd></div>
                        <div><dt>{{ __('सदस्यता') }}</dt><dd>{{ $member->membershipLabel() ?? ($ended ? __(':date को समाप्त', ['date' => $ended]) : __('समाज के स्वीकृत सदस्य, शुल्क बाकी')) }}</dd></div>
                        <div><dt>{{ __('जाँच का समय') }}</dt><dd>{{ Site::date(Site::now()) }}, {{ Site::now()->format('H:i') }}</dd></div>
                    </dl>
                    <p style="margin-top:16px"><small>{{ __('फ़ोटो और नाम को कार्ड दिखाने वाले व्यक्ति से मिलाएँ।') }}</small></p>
                </div>
            @endif
        </div>
    </section>
@endsection
