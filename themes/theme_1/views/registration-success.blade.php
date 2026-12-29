@extends('layout.main')
@section('title', __('आवेदन प्राप्त हुआ'))

@section('main-section')
    <section class="band">
        <div class="center">
            @svg('heroicon-o-check-circle', 'big')
            <h1>{{ __('आपका आवेदन मिल गया') }}</h1>
            <p style="margin-top:12px">{{ __('पंजीकरण के लिए धन्यवाद। समिति की स्वीकृति के बाद आपका नाम सदस्य सूची में जुड़ जाएगा।') }}</p>
            @unless (app()->isLocale('en'))<p lang="en">Thank you for registering. Your name will appear in the member list once the committee approves it.</p>@endunless
            <div class="actions">
                <a class="btn" href="{{ url('/') }}">{{ __('मुखपृष्ठ पर जाएँ') }}</a>
                <a class="btn ghost" href="{{ url('events') }}">{{ __('कार्यक्रम देखें') }}</a>
            </div>
        </div>
    </section>
@endsection
