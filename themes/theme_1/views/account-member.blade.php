@extends('layout.main')
@section('title', $person->full_name)
@php $mobile = $person->mobileFor($me); @endphp

@section('main-section')
    <section class="band">
        @include('partials.account-nav')
        <p style="margin-bottom:24px"><a class="link" href="{{ url('account/members') }}">@svg('heroicon-o-arrow-left', 'ico') {{ __('समाज के सदस्य') }}</a></p>
        <div class="split top profile">
            <div class="side">
                @include('partials.portrait', ['path' => $person->avatar, 'name' => $person->full_name, 'framed' => true])
            </div>
            <div>
                <h1>{{ $person->full_name }}</h1>
                <p class="under">@if ($person->hasPaidMembership())<span class="verified">@svg('heroicon-s-check-badge', 'ico')</span> {{ $person->membershipLabel() }} · @endif{{ __(':count सदस्य फ़ॉलो करते हैं', ['count' => $followers]) }}</p>
                @unless ($person->is($me)) @include('partials.member-actions') @endunless
                <dl class="record">
                    @foreach ($person->sharedDetails($me) as $label => $value)
                        <div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>
                    @endforeach
                </dl>
                @include('partials.member-businesses', ['owner' => $person])
                @if ($mobile)
                    <div class="actions" style="margin-top:24px">
                        <a class="btn ghost" href="https://wa.me/91{{ $mobile }}" target="_blank" rel="noopener noreferrer">WhatsApp</a>
                        <a class="btn ghost" href="{{ url("account/members/{$person->id}/contact") }}">@svg('heroicon-o-user-plus', 'ico') {{ __('फ़ोन में सहेजें') }}</a>
                    </div>
                @else
                    <p style="margin-top:18px">{{ __('इस सदस्य ने अपना मोबाइल नंबर साझा नहीं किया है।') }}</p>
                @endif
                @if ($person->other_members)
                    <h2 style="margin:32px 0 8px">{{ __('परिवार के सदस्य') }}</h2>
                    <dl class="record">
                        @foreach ($person->other_members as $relative)
                            <div><dt>{{ $relative['full_name'] ?? '' }}</dt><dd>{{ implode(' · ', $person->sharedFamilyDetails($relative)) }}</dd></div>
                        @endforeach
                    </dl>
                @endif
            </div>
        </div>
    </section>
@endsection
