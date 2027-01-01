{{-- Everything the committee needs to check one marriage profile --}}
@php use App\Models\MatchProfile; use App\Support\Site; @endphp
<div>
    @if ($profile->photo)<img src="{{ url("matrimonial-photo/{$profile->id}") }}?v={{ substr(md5($profile->photo), 0, 8) }}" alt="Photo" style="max-width:220px;max-height:280px;border-radius:8px;margin-bottom:12px">@endif
    <table style="width:100%;border-collapse:collapse;text-align:left">
        @foreach ([__('वर या वधू') => Site::label(MatchProfile::GENDERS[$profile->gender])] + $profile->privateDetails(true) + $profile->openDetails() + array_filter([__('उम्मीदवार के बारे में') => $profile->about, __('परिवार के बारे में') => $profile->family, __('कैसा जीवनसाथी चाहिए') => $profile->expectations]) as $label => $value)
            <tr style="border-bottom:1px solid rgb(128 128 128 / .2);vertical-align:top"><td style="padding:8px;width:34%;opacity:.75">{{ $label }}</td><td style="padding:8px;overflow-wrap:anywhere">{!! nl2br(e($value)) !!}</td></tr>
        @endforeach
    </table>
    @if ($profile->note)<p style="padding:12px 8px 0">Reason given: {{ $profile->note }}</p>@endif
</div>
