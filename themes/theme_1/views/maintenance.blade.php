@extends('layout.main')

@section('main-section')
    <section class="band">
        <div class="center">
            @svg('heroicon-o-wrench-screwdriver', 'big', ['style' => 'color:var(--primary)'])
            <h1>{{ setting('maintenance.custom_title') ?: __('वेबसाइट पर काम चल रहा है') }}</h1>
            <p style="margin-top:12px">{!! setting('maintenance.custom_message') ?: __('हम जल्द ही लौटेंगे। आवश्यक जानकारी के लिए हमें फ़ोन करें।') !!}</p>
        </div>
    </section>
@endsection
