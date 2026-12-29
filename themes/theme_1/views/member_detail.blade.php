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
        <div class="split top" style="grid-template-columns:minmax(0,300px) minmax(0,1fr)" id="member">
            @include('partials.portrait', ['path' => $member->avatar, 'name' => $member->full_name])
            <div>
                <h1 style="margin-bottom:18px">{{ $member->full_name }}</h1>
                <dl class="record">
                    @foreach ($details as $label => $value)
                        <div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>
                    @endforeach
                </dl>
            </div>
        </div>
    </section>
@endsection
