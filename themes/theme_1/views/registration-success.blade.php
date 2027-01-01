@extends('layout.main')
@section('title', __('आवेदन प्राप्त हुआ'))

@section('main-section')
    <section class="band">
        <div class="center">
            @svg('heroicon-o-check-circle', 'big')
            <h1>{{ __('आपका आवेदन मिल गया') }}</h1>
            <p style="margin-top:12px">{{ __('पंजीकरण के लिए धन्यवाद। समिति की स्वीकृति के बाद आपका नाम सदस्य सूची में जुड़ जाएगा।') }}</p>
            @unless (app()->isLocale('en'))<p lang="en">Thank you for registering. Your name will appear in the member list once the committee approves it.</p>@endunless
            @if ($member)
                <div class="login-card">
                    <h2>{{ __('आपकी लॉगिन जानकारी') }}</h2>
                    <dl class="record">
                        <div><dt>{{ __('सदस्य आईडी') }}</dt><dd translate="no">{{ $member->member_no }}</dd></div>
                        <div><dt>{{ __('यूज़रनेम') }}</dt><dd translate="no">{{ $member->mobile }}<small>{{ __('आपका मोबाइल नंबर') }}</small></dd></div>
                        <div><dt>{{ __('पासवर्ड') }}</dt><dd>
                            @if ($member->usesDefaultPassword())
                                <span translate="no">{{ $member->defaultPassword() }}</span><small>{{ __('आपकी जन्मतिथि: दिन, महीना, वर्ष (DDMMYYYY)') }}</small>
                            @else
                                {{ __('आपका चुना हुआ पासवर्ड') }}
                            @endif
                        </dd></div>
                    </dl>
                    <p>{{ __('यह जानकारी लिख लें या आवेदन की PDF डाउनलोड कर लें। पहली बार लॉगिन करते ही अपना पासवर्ड बदलें।') }}</p>
                </div>
                @if ($member->email && ! $member->email_verified_at)<p>{{ __('आपके ईमेल पर एक लिंक भेजा गया है। सूचनाएँ पाने के लिए उससे ईमेल की पुष्टि करें।') }}</p>@endif
                <div class="actions">
                    <a class="btn" href="{{ url('registration-success/pdf') }}">@svg('heroicon-o-arrow-down-tray', 'ico') {{ __('आवेदन की PDF डाउनलोड करें') }}</a>
                    <a class="btn ghost" href="{{ url('login') }}">{{ __('लॉगिन करें') }}</a>
                </div>
            @else
                <div class="actions">
                    <a class="btn" href="{{ url('/') }}">{{ __('मुखपृष्ठ पर जाएँ') }}</a>
                    <a class="btn ghost" href="{{ url('events') }}">{{ __('कार्यक्रम देखें') }}</a>
                </div>
            @endif
        </div>
    </section>
@endsection
