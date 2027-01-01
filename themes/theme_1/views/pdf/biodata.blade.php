{{-- Rendered by mPDF, which supports tables and simple CSS only --}}
@php use App\Support\Site; use App\Models\MatchProfile; $primary = Site::color('primary'); @endphp
<style>
    body { font-size: 11pt; color: #2a1613; }
    h1 { font-size: 22pt; color: {{ $primary }}; margin: 0; }
    h2 { font-size: 13pt; color: {{ $primary }}; margin: 13pt 0 4pt; }
    table { width: 100%; border-collapse: collapse; }
    .rows td { border-bottom: 0.3pt solid #d8c8c0; padding: 4.5pt 4pt; vertical-align: top; }
    .rows td.k { width: 36%; color: #6b5650; }
    .small { font-size: 9pt; color: #6b5650; }
</style>
<htmlpagefooter name="foot"><div class="small" style="text-align:center">{{ Site::name() }} · {{ __('जानकारी परिवार ने दी है; समाज इसकी पुष्टि नहीं करता।') }} · {{ Site::date(Site::now()) }}</div></htmlpagefooter>
<sethtmlpagefooter name="foot" value="on" />
<table style="border-bottom:2pt solid #f4a018">
    <tr>
        <td style="vertical-align:bottom;padding-bottom:8pt">
            <div class="small" style="font-size:11pt">{{ __('विवाह परिचय') }}</div>
            <h1>{{ $profile->full_name }}</h1>
            <div>{{ Site::label(MatchProfile::GENDERS[$profile->gender]) }} · {{ __(':age वर्ष', ['age' => $profile->age]) }} · {{ $profile->city }}</div>
        </td>
        @if ($cropped)<td style="width:42mm;text-align:right;padding-bottom:8pt"><img src="var:photo" style="width:38mm;height:47.5mm"></td>@endif
    </tr>
</table>
@php
    $birth = array_intersect_key($private, array_flip([__('जन्मतिथि'), __('जन्म समय'), __('जन्म स्थान')]));
    $contact = array_diff_key($private, $birth, [__('पूरा नाम') => 1]);
@endphp
@foreach ([__('जन्म विवरण') => $birth] + $profile->sections() + [__('संपर्क') => $contact] as $heading => $rows)
    @if ($rows)
        <h2>{{ $heading }}</h2>
        <table class="rows">@foreach ($rows as $label => $value)<tr><td class="k">{{ $label }}</td><td>{{ $value }}</td></tr>@endforeach</table>
    @endif
@endforeach
@foreach ([__('उम्मीदवार के बारे में') => $profile->about, __('परिवार के बारे में') => $profile->family, __('कैसा जीवनसाथी चाहिए') => $profile->expectations] as $heading => $text)
    @if ($text)<h2>{{ $heading }}</h2><div>{!! nl2br(e($text)) !!}</div>@endif
@endforeach
