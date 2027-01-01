{{-- What the public pages leave out, and how to see it. $person: the profile to open after login, or null for the list --}}
@php
    $viewer = auth('member')->user();
    $path = isset($person) ? "account/members/{$person->id}" : 'account/members';
@endphp
<div class="gate">
    @svg('heroicon-o-lock-closed', 'ico')
    <div>
        @if ($viewer?->is_active)
            <b>{{ isset($person) ? __('आप लॉगिन हैं। इस सदस्य की पूरी जानकारी देखें।') : __('आप लॉगिन हैं। सदस्यों की पूरी जानकारी देखें।') }}</b>
        @elseif ($viewer)
            <b>{{ __('समिति की स्वीकृति के बाद आप पूरी जानकारी देख सकेंगे।') }}</b>
        @else
            <b>{{ __('पूरी जानकारी केवल समाज के सदस्यों के लिए है') }}</b>
            <p>{{ __('पता, जन्मदिन और परिवार की जानकारी देखने या संदेश भेजने के लिए लॉगिन करें। सदस्य नहीं हैं तो पंजीकरण करें; समिति की स्वीकृति के बाद पूरी जानकारी दिखेगी।') }}</p>
        @endif
    </div>
    <div class="actions">
        @if ($viewer?->is_active)
            <a class="btn" href="{{ url($path) }}">{{ __('पूरी जानकारी देखें') }}</a>
        @elseif ($viewer)
            <a class="btn" href="{{ url('account') }}">{{ __('मेरा खाता') }}</a>
        @else
            {{-- This page asks for the login first and then opens --}}
            <a class="btn" href="{{ url($path) }}" rel="nofollow">{{ __('लॉगिन करें') }}</a>
            <a class="btn ghost" href="{{ url('register') }}">{{ __('पंजीकरण करें') }}</a>
        @endif
    </div>
</div>
