@extends('layout.main')
@section('title', __('मेरा खाता'))
@php use App\Support\Site; use App\Models\Member; @endphp

@section('main-section')
    <section class="band">
        @include('partials.account-nav')
        @if ($update?->isPending())
            <div class="notice wait">
                @svg('heroicon-o-clock', 'ico')
                <div><b>{{ __('आपका बदलाव का अनुरोध समिति के पास है।') }}</b><br>{{ implode(', ', $update->changedLabels()) }}</div>
                <form action="{{ url('account/edit/withdraw') }}" method="POST">@csrf<button class="btn ghost small" type="submit">{{ __('अनुरोध वापस लें') }}</button></form>
            </div>
        @elseif ($update?->status === 'declined')
            <div class="notice bad">@svg('heroicon-o-x-circle', 'ico') <div><b>{{ __('समिति ने आपका पिछला बदलाव स्वीकार नहीं किया।') }}</b><br>{{ __('कारण') }}: {{ $update->note }}</div></div>
        @elseif ($update?->reviewed_at?->gt(now()->subDays(30)))
            <p class="notice">@svg('heroicon-o-check-circle', 'ico') {{ __('समिति ने आपका बदलाव स्वीकार कर लिया है।') }}</p>
        @endif
        @if (! $member->email)
            <p class="notice wait">@svg('heroicon-o-envelope', 'ico') <span>{{ __('संदेश, रुचि और समिति के निर्णय की सूचना पाने के लिए अपना ईमेल जोड़ें।') }} <a href="#alerts">{{ __('अभी जोड़ें') }}</a></span></p>
        @endif
        @if ($member->daysToBirthday() === 0)
            <p class="notice">@svg('heroicon-o-cake', 'ico') {{ __('जन्मदिन की हार्दिक शुभकामनाएँ! समाज की ओर से आपको ढेरों आशीर्वाद।') }}</p>
        @endif
        @if ($notices->isNotEmpty())
            <div class="bulletin">
                <h2>@svg('heroicon-o-megaphone', 'ico') {{ __('समिति की सूचनाएँ') }}</h2>
                @foreach ($notices as $notice)
                    <article>
                        <h3>{{ $notice->title }}</h3>
                        @if ($notice->body)<p>{!! nl2br(e($notice->body)) !!}</p>@endif
                        <small>{{ Site::date($notice->created_at->copy()->setTimezone(config('samaj.timezone'))) }}</small>
                    </article>
                @endforeach
            </div>
        @endif
        <div class="split top profile">
            <div class="side">
                @include('partials.portrait', ['path' => $member->avatar, 'name' => $member->full_name, 'framed' => true])
                <h2>{{ __('सदस्यता कार्ड') }}</h2>
                @include('partials.member-card')
                @if ($member->is_active)
                    <a class="btn" href="{{ url('account/card') }}">@svg('heroicon-o-arrow-down-tray', 'ico') {{ __('कार्ड डाउनलोड करें') }}</a>
                @else
                    <p>{{ __('समिति की स्वीकृति मिलते ही आप यह कार्ड डाउनलोड कर सकेंगे।') }}</p>
                @endif
            </div>
            <div>
                <h1>{{ $member->full_name }}</h1>
                <p style="margin-bottom:18px">{{ $member->is_active ? __('आपकी सदस्यता स्वीकृत है।') : __('आपका आवेदन समिति की स्वीकृति की प्रतीक्षा में है।') }}@if ($member->hasPaidMembership()) <span class="verified">@svg('heroicon-s-check-badge', 'ico')</span> {{ $member->membershipLabel() }}@elseif ($member->is_active) <a href="{{ url('account/membership') }}">{{ __('सदस्यता शुल्क दें') }}</a>@endif</p>
                @php $missing = $member->missingDetails(); @endphp
                @if ($missing && ! $update?->isPending())
                    @php $done = $member->completeness(); @endphp
                    <div class="complete">
                        <label for="done">{{ __('आपकी जानकारी :percent% पूरी है', ['percent' => $done]) }}</label>
                        <progress id="done" max="100" value="{{ $done }}">{{ $done }}%</progress>
                        <p>{{ __('यह जोड़ना बाकी है') }}: {{ implode(', ', $missing) }}. <a href="{{ url('account/edit') }}">{{ __('अभी जोड़ें') }}</a></p>
                    </div>
                @endif
                <dl class="record">
                    @foreach ($member->details() as $label => $value)
                        <div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>
                    @endforeach
                </dl>
                @if ($member->other_members)
                    <h2 style="margin:32px 0 8px">{{ __('परिवार के सदस्य') }}</h2>
                    <dl class="record">
                        @foreach ($member->other_members as $person)
                            <div><dt>{{ Site::label(Member::RELATIONS[$person['relation'] ?? ''] ?? '') }}</dt><dd>{{ $person['full_name'] ?? '' }}</dd></div>
                        @endforeach
                    </dl>
                @endif
                <div class="actions" style="margin-top:24px">
                    @unless ($update?->isPending())<a class="btn" href="{{ url('account/edit') }}">@svg('heroicon-o-pencil-square', 'ico') {{ __('जानकारी बदलें') }}</a>@endunless
                    <a class="btn ghost" href="{{ url('account/pdf') }}">@svg('heroicon-o-arrow-down-tray', 'ico') {{ __('आवेदन की PDF डाउनलोड करें') }}</a>
                    <form action="{{ url('logout') }}" method="POST">@csrf<button class="btn ghost" type="submit">{{ __('लॉगआउट') }}</button></form>
                </div>
                <form class="login-card checks" action="{{ url('account/sharing') }}" method="POST">
                    @csrf
                    <h2>{{ __('दूसरे सदस्यों को क्या दिखे') }}</h2>
                    <p>{{ __('लॉगिन किए हुए स्वीकृत सदस्य आपकी बाकी जानकारी देख सकते हैं। मोबाइल, फ़ोन नंबर और ब्लड ग्रुप तभी दिखेंगे जब आप यहाँ अनुमति दें। जन्म का वर्ष किसी को नहीं दिखता।') }}</p>
                    <label><input type="checkbox" name="show_contact" value="1" @checked($member->show_contact)> {{ __('मेरा मोबाइल और फ़ोन नंबर दिखाएँ') }}</label>
                    <label><input type="checkbox" name="show_blood" value="1" @checked($member->show_blood)> {{ __('मेरा और परिवार का ब्लड ग्रुप दिखाएँ') }}</label>
                    <label><input type="checkbox" name="blood_donor" value="1" @checked($member->blood_donor)> {{ __('मैं रक्तदान के लिए तैयार हूँ: मेरा ब्लड ग्रुप और मोबाइल नंबर दिखाएँ') }}</label>
                    @unless ($member->blood_group)<p>{{ __('आपका ब्लड ग्रुप दर्ज नहीं है। रक्तदाता सूची के लिए उसे "जानकारी बदलें" से जोड़ें।') }}</p>@endunless
                    <button class="btn small" type="submit">{{ __('पसंद सहेजें') }}</button>
                </form>
                <form class="login-card checks" id="alerts" action="{{ url('account/alerts') }}" method="POST">
                    @csrf
                    <h2>{{ __('ईमेल सूचनाएँ') }}</h2>
                    <p>{{ Site::has('matrimonial') ? __('नए संदेश, नंबर के अनुरोध, विवाह रुचि और सुझाव, समिति के निर्णय और सदस्यता नवीनीकरण की सूचना ईमेल पर पाएँ। आपका ईमेल दूसरे सदस्यों को नहीं दिखता।') : __('नए संदेश, नंबर के अनुरोध, समिति के निर्णय और सदस्यता नवीनीकरण की सूचना ईमेल पर पाएँ। आपका ईमेल दूसरे सदस्यों को नहीं दिखता।') }}</p>
                    <div class="email">
                        <label for="email">{{ __('ईमेल') }}</label>
                        <input class="select" id="email" name="email" type="email" maxlength="255" autocomplete="email" value="{{ old('email', $member->email) }}" @error('email') aria-invalid="true" aria-describedby="email-err" @enderror>
                        @error('email')<p class="err" id="email-err">{{ $message }}</p>@enderror
                    </div>
                    @if ($member->email)
                        <p>@if ($member->email_verified_at)@svg('heroicon-o-check-circle', 'ico') {{ __('ईमेल की पुष्टि हो चुकी है।') }}@else{{ __('इस ईमेल की पुष्टि बाकी है। हमारे भेजे लिंक को खोलें; स्पैम फ़ोल्डर भी देखें।') }}@endif</p>
                    @endif
                    <label><input type="checkbox" name="email_alerts" value="1" @checked($errors->has('email') ? old('email_alerts') : $member->email_alerts)> {{ __('मुझे ईमेल पर सूचनाएँ भेजें') }}</label>
                    <div class="actions">
                        <button class="btn small" type="submit">{{ __('सहेजें') }}</button>
                        @if ($member->email && ! $member->email_verified_at)<button class="btn ghost small" type="submit" formaction="{{ url('account/alerts/resend') }}" formnovalidate>{{ __('लिंक फिर भेजें') }}</button>@endif
                    </div>
                </form>
            </div>
        </div>
    </section>
@endsection
