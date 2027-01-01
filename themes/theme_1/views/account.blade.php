@extends('layout.main')
@section('title', __('मेरा खाता'))
@php use App\Support\Site; use App\Models\Member; @endphp

@section('main-section')
    <section class="band">
        @if (session('success'))
            <p class="notice" role="status">@svg('heroicon-o-check-circle', 'ico') {{ session('success') }}</p>
        @endif
        <div class="split top" style="grid-template-columns:minmax(0,300px) minmax(0,1fr)" id="member">
            @include('partials.portrait', ['path' => $member->avatar, 'name' => $member->full_name])
            <div>
                <h1>{{ $member->full_name }}</h1>
                <p style="margin-bottom:18px">{{ $member->is_active ? __('आपकी सदस्यता स्वीकृत है।') : __('आपका आवेदन समिति की स्वीकृति की प्रतीक्षा में है।') }}</p>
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
                <p style="margin-top:18px">{{ __('कोई जानकारी बदलनी हो तो समिति से संपर्क करें।') }}</p>
                <div class="actions" style="margin-top:24px">
                    <a class="btn" href="{{ url('account/pdf') }}">@svg('heroicon-o-arrow-down-tray', 'ico') {{ __('आवेदन की PDF डाउनलोड करें') }}</a>
                    <a class="btn ghost" href="{{ url('account/password') }}">{{ __('पासवर्ड बदलें') }}</a>
                    <form action="{{ url('logout') }}" method="POST">@csrf<button class="btn ghost" type="submit">{{ __('लॉगआउट') }}</button></form>
                </div>
            </div>
        </div>
    </section>
@endsection
