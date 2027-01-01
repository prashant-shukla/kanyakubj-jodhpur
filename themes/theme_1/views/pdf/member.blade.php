{{-- Rendered by mPDF, which supports tables and simple CSS only --}}
@php use App\Support\Site; use App\Models\Member; $primary = Site::color('primary'); @endphp
<style>
    body { font-size: 10.5pt; color: #2a1613; }
    h1 { font-size: 17pt; color: {{ $primary }}; margin: 0; }
    h2 { font-size: 12.5pt; color: {{ $primary }}; margin: 16pt 0 5pt; }
    table { width: 100%; border-collapse: collapse; }
    .rows td, .rows th { border-bottom: 0.3pt solid #d8c8c0; padding: 5pt 4pt; text-align: left; vertical-align: top; }
    .rows td.k { width: 34%; color: #6b5650; }
    .login { background-color: #fbf3ea; }
    .login td { padding: 6pt 8pt; }
    .small { font-size: 9pt; color: #6b5650; }
</style>
<htmlpagefooter name="foot"><div class="small" style="text-align:center">{{ $member->member_no }} · {PAGENO}/{nbpg}</div></htmlpagefooter>
<sethtmlpagefooter name="foot" value="on" />
<table>
    <tr>
        <td style="vertical-align:middle">
            <h1>{{ Site::name() }}</h1>
            <div>{{ __('रजि. नं. 01 / 93, जोधपुर') }}</div>
            <div style="font-size:13pt;margin-top:8pt"><b>{{ __('सदस्यता आवेदन पत्र') }}</b></div>
            <div class="small">{{ __('आवेदन की तिथि') }}: {{ Site::date($member->created_at->copy()->setTimezone(config('samaj.timezone'))) }}</div>
        </td>
        @if ($photo)<td style="width:32mm;text-align:right"><img src="{{ $photo }}" style="max-width:30mm;max-height:36mm"></td>@endif
    </tr>
</table>
<h2>{{ __('आपकी लॉगिन जानकारी') }}</h2>
<table class="login">
    <tr><td style="width:34%">{{ __('सदस्य आईडी') }}</td><td><b>{{ $member->member_no }}</b></td></tr>
    <tr><td>{{ __('यूज़रनेम') }}</td><td><b>{{ $member->mobile }}</b></td></tr>
    <tr><td>{{ __('पासवर्ड') }}</td><td>{{ $member->usesDefaultPassword() ? __('आपकी जन्मतिथि: दिन, महीना, वर्ष (DDMMYYYY)') : __('आपका चुना हुआ पासवर्ड') }}</td></tr>
    <tr><td>{{ __('लॉगिन पृष्ठ') }}</td><td>{{ url('login') }}</td></tr>
</table>
@if ($member->usesDefaultPassword())<p class="small">{{ __('पहली बार लॉगिन करते ही अपना पासवर्ड बदलें।') }}</p>@endif
<h2>{{ Site::label('मुखिया की जानकारी / Head Member') }}</h2>
<table class="rows">
    @foreach ([__('नाम') => $member->full_name] + $member->details() as $label => $value)
        <tr><td class="k">{{ $label }}</td><td>{{ $value }}</td></tr>
    @endforeach
</table>
@if ($member->other_members)
    <h2>{{ __('परिवार के सदस्य') }}</h2>
    @foreach ($member->other_members as $person)
        <table class="rows" style="margin-bottom:9pt;page-break-inside:avoid">
            <tr><th colspan="2">{{ $loop->iteration }}. {{ $person['full_name'] ?? '' }}</th></tr>
            @foreach (Member::familyDetails($person) as $label => $value)
                <tr><td class="k">{{ $label }}</td><td>{{ $value }}</td></tr>
            @endforeach
        </table>
    @endforeach
@endif
