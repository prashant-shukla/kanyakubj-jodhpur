{{-- What a member asked to change: the old value next to the new one --}}
@php use App\Models\MemberUpdate; use App\Support\Site; @endphp
<div style="overflow-x:auto">
    <table style="width:100%;border-collapse:collapse;text-align:left">
        <thead>
            <tr style="border-bottom:1px solid rgb(128 128 128 / .35)"><th style="padding:8px">Field</th><th style="padding:8px">Now</th><th style="padding:8px">Requested</th></tr>
        </thead>
        <tbody>
            @foreach ($update->new_values as $field => $new)
                <tr style="border-bottom:1px solid rgb(128 128 128 / .2);vertical-align:top">
                    <td style="padding:8px">{{ Site::label(MemberUpdate::LABELS[$field] ?? $field) }}</td>
                    @foreach ([$update->old_values[$field] ?? null, $new] as $value)
                        <td style="padding:8px;overflow-wrap:anywhere;{{ $loop->last ? 'font-weight:600' : '' }}">
                            @if ($field === 'avatar' && $value)
                                <img src="{{ Site::media($value) }}" alt="" style="width:96px;height:96px;object-fit:cover;border-radius:8px">
                            @else
                                @forelse (MemberUpdate::lines($field, $value) as $line)<div>{{ $line }}</div>@empty<span style="opacity:.6">Empty</span>@endforelse
                            @endif
                        </td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>
    @if ($update->note)<p style="padding:12px 8px 0">Reason given: {{ $update->note }}</p>@endif
</div>
