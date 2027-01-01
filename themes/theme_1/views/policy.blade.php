@extends('layout.main')
@section('title', $heading = ['terms' => __('नियम और शर्तें'), 'privacy' => __('गोपनीयता नीति'), 'refund' => __('शुल्क वापसी नीति')][$page])
@php
    use App\Support\Site;
    // Change this date whenever the wording changes.
    $updated = '2027-01-01';
@endphp

@section('main-section')
    @include('partials.title', ['heading' => $heading, 'lead' => __('अंतिम बदलाव: :date', ['date' => Site::date($updated)]), 'image' => 'gathering'])

    <section class="band">
        <div class="prose policy">
            @include("policy.$page-".app()->getLocale())
            <h2>{{ __('संपर्क') }}</h2>
            <p>{{ Site::name() }}@if (Site::address())<br>{{ Site::address() }}@endif<br>
                {{ __('फ़ोन') }}: <a href="tel:+91{{ Site::phones()[0] }}">{{ Site::phones()[0] }}</a><br>
                {{ __('ईमेल') }}: <a href="mailto:{{ Site::email() }}">{{ Site::email() }}</a></p>
            <p>@foreach (array_diff_key(['terms' => __('नियम और शर्तें'), 'privacy' => __('गोपनीयता नीति'), 'refund' => __('शुल्क वापसी नीति')], [$page => 1]) as $path => $label)<a href="{{ url($path) }}">{{ $label }}</a>@unless ($loop->last) · @endunless @endforeach</p>
        </div>
    </section>
@endsection
