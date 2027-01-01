@extends('layout.main')
@section('title', __('सदस्यता'))
@php use App\Support\Site; use App\Models\MemberPayment; $label = $member->membershipLabel(); @endphp

@section('main-section')
    <section class="band">
        @include('partials.account-nav')
        <h1>{{ __('सदस्यता') }}</h1>
        @if ($label)
            <p class="notice" style="margin-top:18px">@svg('heroicon-s-check-badge', 'ico') <b>{{ $label }}</b></p>
        @elseif (! $member->is_active)
            <p class="notice wait" style="margin-top:18px">@svg('heroicon-o-clock', 'ico') {{ __('समिति की स्वीकृति के बाद आप सदस्यता शुल्क दे सकेंगे।') }}</p>
        @else
            <p style="margin-top:8px">{{ $member->membership_plan ? __('आपकी वार्षिक सदस्यता समाप्त हो गई है। नीचे से फिर शुरू करें।') : __('सदस्यता शुल्क देकर समाज के सदस्य बनें।') }}</p>
        @endif

        @if ($member->membership_plan !== 'lifetime' || ! $label)
            <div class="plans">
                @foreach ($fees as $plan => $fee)
                    <div @class(['plan', 'best' => $plan === 'lifetime'])>
                        <h2>{{ Site::label(MemberPayment::PLANS[$plan]) }}</h2>
                        <p class="fee">₹{{ number_format($fee) }}</p>
                        <p>{{ $plan === 'lifetime' ? __('एक बार दें, हमेशा के सदस्य बनें') : __('भुगतान के दिन से एक वर्ष तक') }}</p>
                        <ul>
                            <li>@svg('heroicon-o-check', 'ico') {{ __('सदस्यता कार्ड पर सदस्यता और वैधता') }}</li>
                            <li>@svg('heroicon-o-check', 'ico') {{ __('सदस्य सूची में सत्यापित निशान') }}</li>
                            @if (Site::has('matrimonial'))<li>@svg('heroicon-o-check', 'ico') {{ __('परिवार के लिए विवाह प्रोफ़ाइल और रुचियाँ') }}</li>@endif
                            @if (Site::has('business'))<li>@svg('heroicon-o-check', 'ico') {{ __('वेबसाइट की व्यापार सूची में आपका व्यापार') }}</li>@endif
                            <li>@svg('heroicon-o-check', 'ico') {{ __('भुगतान की रसीद (PDF)') }}</li>
                        </ul>
                        @if ($member->canPay($plan) && $online)
                            <form action="{{ url('account/membership') }}" method="POST">@csrf<input type="hidden" name="plan" value="{{ $plan }}"><button class="btn" type="submit">{{ __('₹:fee का भुगतान करें', ['fee' => number_format($fee)]) }}</button></form>
                        @elseif ($label && $plan === 'annual')
                            <p><small>{{ __('समाप्ति से 60 दिन पहले नवीनीकरण कर सकेंगे।') }}</small></p>
                        @endif
                    </div>
                @endforeach
            </div>
            @if ($member->is_active && ! $online)
                <p class="notice wait">@svg('heroicon-o-information-circle', 'ico') {{ __('ऑनलाइन भुगतान अभी उपलब्ध नहीं है। शुल्क देने के लिए समिति से संपर्क करें।') }}</p>
            @elseif ($member->is_active)
                <p><small>{{ __('भुगतान Cashfree के सुरक्षित पेज पर होता है। कार्ड या बैंक की जानकारी हमारी वेबसाइट पर नहीं आती।') }}</small></p>
                <p><small>{{ __('शुल्क वापस नहीं किया जाता। भुगतान करके आप इन्हें स्वीकार करते हैं:') }} <a href="{{ url('terms') }}">{{ __('नियम और शर्तें') }}</a>, <a href="{{ url('refund') }}">{{ __('शुल्क वापसी नीति') }}</a></small></p>
            @endif
        @endif

        @if ($payments->isNotEmpty())
            <h2 style="margin:36px 0 8px">{{ __('आपके भुगतान') }}</h2>
            <dl class="record">
                @foreach ($payments as $payment)
                    <div><dt>{{ $payment->paidOn() }}</dt><dd>{{ Site::label(MemberPayment::PLANS[$payment->plan]) }} · ₹{{ number_format($payment->amount, 2) }}
                        @if ($payment->isPaid()) · <a href="{{ url("account/membership/receipt/{$payment->order_id}") }}">{{ __('रसीद डाउनलोड करें') }}</a>@else · {{ __('राशि वापस की गई') }}@endif</dd></div>
                @endforeach
            </dl>
        @endif
    </section>
@endsection
