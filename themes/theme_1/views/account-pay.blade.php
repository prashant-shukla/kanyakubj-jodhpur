@extends('layout.main')
@section('title', __('भुगतान'))
@php use App\Support\Site; use App\Models\MemberPayment; @endphp

@section('main-section')
    <section class="band">
        @include('partials.account-nav')
        <h1>{{ __('भुगतान') }}</h1>
        @if ($mode === 'sandbox')<p class="notice wait" style="margin-top:18px">{{ __('यह परीक्षण मोड है। असली पैसे नहीं कटेंगे।') }}</p>@endif
        <div class="login-card panel">
            <dl class="record">
                <div><dt>{{ __('सदस्यता') }}</dt><dd>{{ Site::label(MemberPayment::PLANS[$payment->plan]) }}</dd></div>
                <div><dt>{{ __('राशि') }}</dt><dd>₹{{ number_format($payment->amount, 2) }}</dd></div>
                <div><dt>{{ __('ऑर्डर नंबर') }}</dt><dd translate="no">{{ $payment->order_id }}</dd></div>
            </dl>
            <div class="actions" style="margin-top:20px">
                <button class="btn" type="button" id="pay" data-session="{{ $payment->session_id }}" data-mode="{{ $mode }}">@svg('heroicon-o-lock-closed', 'ico') {{ __('सुरक्षित भुगतान पेज खोलें') }}</button>
                <a class="btn ghost" href="{{ url('account/membership') }}">{{ __('वापस जाएँ') }}</a>
            </div>
            <p class="err" id="pay-error" role="alert" hidden>{{ __('भुगतान पेज नहीं खुल सका। इंटरनेट जाँचें और पेज फिर से खोलें।') }}</p>
        </div>
    </section>
@endsection
@push('scripts')
    <script src="https://sdk.cashfree.com/js/v3/cashfree.js"></script>
    <script>
        document.getElementById('pay').addEventListener('click', async (event) => {
            const { session, mode } = event.currentTarget.dataset;
            const failed = () => { document.getElementById('pay-error').hidden = false; };
            try {
                const result = await Cashfree({ mode }).checkout({ paymentSessionId: session, redirectTarget: '_self' });
                if (result?.error) failed();
            } catch (e) { failed(); }
        });
    </script>
@endpush
