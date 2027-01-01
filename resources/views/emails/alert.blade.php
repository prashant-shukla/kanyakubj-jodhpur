@php use App\Support\Site; @endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>{{ $title }}</title></head>
<body style="margin:0;padding:24px 12px;background:#fdf6ea;font-family:'Noto Sans Devanagari',Mangal,Arial,sans-serif;color:#2a1613">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td align="center">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border:1px solid #ead9bd;border-top:4px solid {{ config('samaj.colors.primary') }}">
            <tr><td style="padding:22px 28px 0;font-size:15px;font-weight:bold;color:{{ config('samaj.colors.primary') }}">{{ Site::name() }}</td></tr>
            <tr><td style="padding:14px 28px 0;font-size:22px;line-height:1.4;font-weight:bold">{{ $title }}</td></tr>
            @foreach ($lines as $line)<tr><td style="padding:12px 28px 0;font-size:16px;line-height:1.6">{!! nl2br(e($line)) !!}</td></tr>@endforeach
            <tr><td style="padding:24px 28px 30px"><a href="{{ $link }}" style="display:inline-block;padding:13px 26px;background:{{ config('samaj.colors.primary') }};color:#ffffff;font-size:16px;font-weight:bold;text-decoration:none;border-radius:6px">{{ $button }}</a></td></tr>
        </table>
        @if ($offLink)<p style="max-width:560px;font-size:13px;line-height:1.6;color:#6d5650">{{ __('यह ईमेल आपको सदस्य होने के नाते मिला है।') }} <a href="{{ $offLink }}" style="color:#6d5650">{{ __('ईमेल सूचनाएँ बंद करें') }}</a></p>@endif
    </td></tr></table>
</body>
</html>
