@php
    use App\Support\Site;
    $bank = collect(config('samaj.bank'))->mapWithKeys(fn ($value, $label) => [__($label) => $value]);
    $uploaded = Site::media(setting('community.payment'));
    $upi = $uploaded ? null : config('samaj.upi');
@endphp
<div class="ways">
<div class="scan">
    <img src="{{ $uploaded ?? asset('theme_1/img/upi-qr.svg') }}" alt="{{ __('दान के लिए भुगतान QR कोड') }}">
    <p>{{ __('किसी भी UPI ऐप से स्कैन करें') }}</p>
    @if ($upi)
        <p class="upi" translate="no">{{ $upi['id'] }}</p>
        <a class="btn phone-only" href="{{ $upi['link'] }}">{{ __('UPI ऐप से दान करें') }}</a>
        <button class="btn ghost" type="button" data-copied="{{ __('कॉपी हो गया') }}" data-copy="{{ $upi['id'] }}">{{ __('UPI ID कॉपी करें') }}</button>
    @endif
</div>
<div class="account">
<dl>
    @foreach ($bank as $label => $value)
        <div><dt>{{ $label }}</dt><dd translate="no">{{ $value }}</dd></div>
    @endforeach
</dl>
<button class="btn" type="button" data-copied="{{ __('कॉपी हो गया') }}" data-copy="{{ $bank->map(fn ($v, $k) => "$k: $v")->implode("\n") }}">{{ __('बैंक विवरण कॉपी करें') }}</button>
</div>
</div>
