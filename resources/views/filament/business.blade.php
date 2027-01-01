{{-- Everything the committee needs to check one business --}}
@php use App\Models\Business; use App\Support\Site; @endphp
<div>
    @if ($business->photo)<img src="{{ $business->photoUrl() }}" alt="Photo" style="max-width:320px;max-height:240px;border-radius:8px;margin-bottom:12px">@endif
    <table style="width:100%;border-collapse:collapse;text-align:left">
        @foreach (array_filter(['Category' => Site::label(Business::CATEGORIES[$business->category] ?? null), 'About' => $business->about, 'City' => $business->city, 'Address' => $business->address, 'Phone' => $business->phone, 'WhatsApp' => $business->whatsapp, 'Email' => $business->email, 'Website' => $business->website, 'Opening hours' => $business->hours, 'Member' => $business->member->full_name.' ('.$business->member->member_no.'), '.$business->member->mobile]) as $label => $value)
            <tr style="border-bottom:1px solid rgb(128 128 128 / .2);vertical-align:top"><td style="padding:8px;width:34%;opacity:.75">{{ $label }}</td><td style="padding:8px;overflow-wrap:anywhere">{!! nl2br(e($value)) !!}</td></tr>
        @endforeach
    </table>
    @if ($business->note)<p style="padding:12px 8px 0">Reason given: {{ $business->note }}</p>@endif
</div>
