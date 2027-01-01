@extends('layout.main')
@php $confirm = $action === 'confirm'; @endphp
@section('title', $confirm ? __('ईमेल की पुष्टि') : __('ईमेल सूचनाएँ'))

@section('main-section')
    <section class="band">
        <div class="center">
            @if (! $member)
                @svg('heroicon-o-exclamation-circle', 'big')
                <h1>{{ __('यह लिंक अब मान्य नहीं है') }}</h1>
                <p style="margin-top:12px">{{ __('लॉगिन करके अपने खाते में ईमेल सूचनाएँ बदलें या नया लिंक मँगाएँ।') }}</p>
            @elseif ($done)
                @svg('heroicon-o-check-circle', 'big')
                <h1>{{ $confirm ? __('आपके ईमेल की पुष्टि हो गई है') : __('ईमेल सूचनाएँ बंद कर दी गई हैं') }}</h1>
                <p style="margin-top:12px">{{ $confirm ? __('अब ज़रूरी सूचनाएँ इस पते पर मिलेंगी।') : __('आप इन्हें अपने खाते से कभी भी फिर चालू कर सकते हैं।') }}</p>
            @else
                @svg('heroicon-o-envelope', 'big')
                <h1>{{ $confirm ? __('अपने ईमेल की पुष्टि करें') : __('ईमेल सूचनाएँ बंद करें?') }}</h1>
                <p style="margin-top:12px" translate="no">{{ $member->email }}</p>
                <form action="{{ request()->fullUrl() }}" method="POST" style="margin-top:20px">@csrf<button class="btn" type="submit">{{ $confirm ? __('ईमेल की पुष्टि करें') : __('सूचनाएँ बंद करें') }}</button></form>
            @endif
            @if (! $member || $done)<div class="actions"><a class="btn" href="{{ url('account') }}">{{ __('मेरा खाता खोलें') }}</a></div>@endif
        </div>
    </section>
@endsection
