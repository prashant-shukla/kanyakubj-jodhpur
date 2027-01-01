@extends('layout.main')
@section('title', $member->full_name)
@php
    $details = array_filter([
        __('व्यवसाय') => $member->occupation,
        __('गोत्र') => App\Support\Site::label($member->gotra_label),
        __('अस्पद') => $member->aspad,
    ]);
@endphp

@section('main-section')
    <section class="band">
        <p style="margin-bottom:24px"><a class="link" href="{{ url('members-details') }}">@svg('heroicon-o-arrow-left', 'ico') {{ __('सदस्य सूची') }}</a></p>
        <div class="split top profile">
            @include('partials.portrait', ['path' => $member->avatar, 'name' => $member->full_name, 'framed' => true])
            <div>
                <h1 style="margin-bottom:18px">{{ $member->full_name }}</h1>
                <dl class="record">
                    @foreach ($details as $label => $value)
                        <div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>
                    @endforeach
                    {{-- The same rows for everyone, so that they do not tell which details a member filled in --}}
                    @foreach ([__('पिता का नाम'), __('जन्मदिन'), __('पता'), __('परिवार')] as $label)
                        <div class="locked"><dt>{{ $label }}</dt><dd>@svg('heroicon-o-lock-closed', 'ico') {{ __('केवल सदस्यों के लिए') }}</dd></div>
                    @endforeach
                </dl>
                @include('partials.member-businesses', ['owner' => $member])
                @include('partials.member-gate', ['person' => $member])
            </div>
        </div>
    </section>
@endsection
