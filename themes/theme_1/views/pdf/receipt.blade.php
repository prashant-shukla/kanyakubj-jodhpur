{{-- Rendered by mPDF, which supports tables and simple CSS only --}}
@php use App\Support\Site; use App\Models\MemberPayment; $primary = Site::color('primary'); @endphp
<style>
    body { font-size: 10.5pt; color: #2a1613; }
    table { width: 100%; border-collapse: collapse; }
    .rows td { border-bottom: 0.3pt solid #d8c8c0; padding: 6pt 4pt; }
    .rows td.k { width: 36%; color: #6b5650; }
</style>
<table style="background-color:{{ $primary }};color:{{ Site::textOn($primary) }}">
    <tr>
        <td style="width:20mm;padding:3mm">@if ($logo)<img src="var:logo" style="width:14mm;height:14mm">@endif</td>
        <td><div style="font-size:14pt"><b>{{ Site::name() }}</b></div><div>{{ __('रजि. नं. 01 / 93, जोधपुर') }}</div></td>
    </tr>
</table>
<h2 style="color:{{ $primary }}">{{ __('सदस्यता शुल्क की रसीद') }}</h2>
<table class="rows">
    @foreach (array_filter([
        __('रसीद नंबर') => $payment->order_id,
        __('भुगतान की तिथि') => $payment->paidOn(),
        __('नाम') => $member->full_name,
        __('सदस्य आईडी') => $member->member_no,
        __('सदस्यता') => Site::label(MemberPayment::PLANS[$payment->plan]),
        __('भुगतान का तरीका') => ['cashfree' => __('ऑनलाइन'), 'cash' => __('नकद'), 'upi' => 'UPI', 'bank' => __('बैंक')][$payment->method] ?? '',
        __('संदर्भ') => $payment->reference,
    ]) as $label => $value)
        <tr><td class="k">{{ $label }}</td><td>{{ $value }}</td></tr>
    @endforeach
    <tr><td class="k">{{ __('राशि') }}</td><td style="font-size:14pt"><b>₹{{ number_format($payment->amount, 2) }}</b></td></tr>
</table>
<p style="font-size:9pt;color:#6b5650">{{ __('यह रसीद कंप्यूटर से बनी है, इस पर हस्ताक्षर की आवश्यकता नहीं है।') }}</p>
