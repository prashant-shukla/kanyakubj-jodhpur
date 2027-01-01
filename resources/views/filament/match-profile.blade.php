{{-- Everything the committee needs to check one marriage profile --}}
@php use App\Models\MatchProfile; use App\Models\MatchReport; use App\Support\Site; @endphp
<div>
    @foreach ($profile->reports()->whereNull('handled_at')->with('member')->get() as $report)
        <p style="padding:10px 12px;margin-bottom:10px;border-left:4px solid #dc2626;background:rgb(220 38 38 / .08)"><b>Reported by {{ $report->member->full_name }} ({{ $report->member->member_no }}):</b> {{ str(MatchReport::REASONS[$report->reason] ?? $report->reason)->afterLast(' / ') }}@if ($report->details)<br>{{ $report->details }}@endif</p>
    @endforeach
    <div style="display:flex;flex-wrap:wrap;gap:10px;margin-bottom:12px">@foreach (array_keys($profile->photos()) as $key)<a href="{{ url("matrimonial-photo/{$profile->id}/$key") }}" target="_blank"><img src="{{ url("matrimonial-photo/{$profile->id}/$key") }}" alt="Photo {{ $loop->iteration }}" style="max-width:220px;max-height:220px;border-radius:8px"></a>@endforeach</div>
    <table style="width:100%;border-collapse:collapse;text-align:left">
        @foreach ([__('वर या वधू') => Site::label(MatchProfile::GENDERS[$profile->gender])] + $profile->privateDetails(true) + $profile->openDetails() + array_filter([__('उम्मीदवार के बारे में') => $profile->about, __('परिवार के बारे में') => $profile->family, __('कैसा जीवनसाथी चाहिए') => $profile->expectations]) as $label => $value)
            <tr style="border-bottom:1px solid rgb(128 128 128 / .2);vertical-align:top"><td style="padding:8px;width:34%;opacity:.75">{{ $label }}</td><td style="padding:8px;overflow-wrap:anywhere">{!! nl2br(e($value)) !!}</td></tr>
        @endforeach
    </table>
    @if ($wants = $profile->preferences())<p style="padding:12px 8px 0">Looking for: {{ collect($wants)->map(fn ($value, $label) => "$label: $value")->implode(' · ') }}</p>@endif
    @if ($profile->note)<p style="padding:12px 8px 0">Reason given: {{ $profile->note }}</p>@endif
</div>
