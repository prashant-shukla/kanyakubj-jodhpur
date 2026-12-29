@php
    use App\Support\Site;
    $bank = collect(config('samaj.bank'))->mapWithKeys(fn ($value, $label) => [__($label) => $value]);
    $qr = Site::media(setting('community.payment'));
@endphp
@if ($qr)
    <img src="{{ $qr }}" alt="{{ __('दान के लिए भुगतान QR कोड') }}">
@endif
<dl>
    @foreach ($bank as $label => $value)
        <div><dt>{{ $label }}</dt><dd translate="no">{{ $value }}</dd></div>
    @endforeach
</dl>
<button class="btn" type="button" data-copied="{{ __('कॉपी हो गया') }}" data-copy="{{ $bank->map(fn ($v, $k) => "$k: $v")->implode("\n") }}">{{ __('बैंक विवरण कॉपी करें') }}</button>
