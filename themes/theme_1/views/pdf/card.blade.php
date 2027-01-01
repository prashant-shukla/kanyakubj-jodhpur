{{-- 86 x 54 mm, front and back, rendered by mPDF. Every box has a fixed place, and overflow:auto shrinks long text to fit it. --}}
@php
    use App\Support\Site;
    $primary = Site::color('primary');
    $gold = Site::color('secondary');
    $on = Site::textOn($primary);
@endphp
<style>
    body { font-size: 7.5pt; color: #2a1613; }
    div.box { position: absolute; overflow: auto; }
    table { border-collapse: collapse; width: 100%; }
    td { padding: 0 0 0.7mm; vertical-align: top; }
    .k { color: #7a625b; font-size: 6.5pt; }
</style>
<div class="box" style="left:0;top:0;width:86mm;height:54mm;background-color:#fffaf0"></div>
<div class="box" style="left:0;top:0;width:86mm;height:13mm;background-color:{{ $primary }}"></div>
<div class="box" style="left:0;top:13mm;width:86mm;height:0.8mm;background-color:{{ $gold }}"></div>
@if ($logo)<div class="box" style="left:3mm;top:1.2mm;width:10.6mm;height:10.6mm"><img src="var:logo" style="width:10.5mm;height:10.5mm"></div>@endif
<div class="box" style="left:15.5mm;top:2.2mm;width:68mm;height:5.5mm;font-size:10pt;color:{{ $on }}"><b>{{ Site::name() }}</b></div>
<div class="box" style="left:15.5mm;top:7.6mm;width:68mm;height:4mm;font-size:7pt;color:{{ $on }}">{{ __('रजि. नं. 01 / 93, जोधपुर') }}</div>

@if ($cropped)
    <div class="box" style="left:4mm;top:16.5mm;width:20.8mm;height:26mm;background-color:{{ $gold }}"></div>
    <div class="box" style="left:4.6mm;top:17.1mm;width:19.6mm;height:24.8mm"><img src="var:photo" style="width:19.6mm;height:24.5mm"></div>
@else
    <div class="box" style="left:4mm;top:16.5mm;width:20.4mm;height:25.6mm;border:0.3mm solid {{ $gold }};background-color:#ffffff"></div>
    <div class="box" style="left:4mm;top:22mm;width:20.8mm;height:16mm;text-align:center;font-size:30pt;color:{{ $primary }}">{{ grapheme_substr($member->first_name, 0, 1) }}</div>
@endif
<div class="box" style="left:3mm;top:43.3mm;width:22.8mm;height:4.6mm;text-align:center;font-size:9pt;color:{{ $primary }}"><b>{{ $member->member_no }}</b></div>

<div class="box" style="left:28mm;top:16mm;width:55mm;height:6.5mm;font-size:12pt;color:{{ $primary }}"><b>{{ $member->full_name }}</b></div>
<div class="box" style="left:28mm;top:23.5mm;width:55mm;height:24mm">
    <table>
        @foreach ($member->cardFront() as $label => $value)
            <tr><td class="k" style="width:17mm">{{ $label }}</td><td><b>{{ $value }}</b></td></tr>
        @endforeach
    </table>
</div>
<div class="box" style="left:0;top:49mm;width:86mm;height:5mm;background-color:{{ $gold }}"></div>
<div class="box" style="left:0;top:49.6mm;width:86mm;height:4mm;text-align:center;font-size:7.5pt;color:{{ Site::textOn($gold) }}"><b>{{ $member->membershipLabel() ?? __('सदस्यता कार्ड') }}</b></div>

<pagebreak />
<div class="box" style="left:0;top:0;width:86mm;height:54mm;background-color:#fffaf0"></div>
<div class="box" style="left:0;top:0;width:86mm;height:2.5mm;background-color:{{ $gold }}"></div>
<div class="box" style="left:5mm;top:6mm;width:50mm;height:30mm">
    <table>
        @foreach ($member->cardBack() as $label => $value)
            <tr><td class="k" style="width:15mm">{{ $label }}</td><td><b>{{ $value }}</b></td></tr>
        @endforeach
    </table>
</div>
<div class="box" style="left:58mm;top:5mm;width:24mm;height:25mm;text-align:center"><barcode code="{{ $member->cardUrl() }}" type="QR" error="M" size="0.92" disableborder="1" /></div>
<div class="box" style="left:56mm;top:30.5mm;width:28mm;height:6.5mm;text-align:center;font-size:6pt;color:#7a625b">{{ __('सदस्यता जाँचने के लिए स्कैन करें') }}</div>
<div class="box" style="left:0;top:38mm;width:86mm;height:16mm;background-color:{{ $primary }}"></div>
<div class="box" style="left:4mm;top:39.5mm;width:78mm;height:13mm;text-align:center;font-size:7pt;color:{{ $on }}">
    <b>{{ __('यह कार्ड मिलने पर कृपया समाज को लौटाएँ') }}</b>
    @if (Site::address())<br>{{ Site::address() }}@endif
    <br>{{ implode(' · ', array_slice(Site::phones(), 0, 2)) }}
</div>
