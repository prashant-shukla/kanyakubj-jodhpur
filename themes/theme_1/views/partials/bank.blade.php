@php
    use App\Support\Site;
    $bank = config('samaj.bank');
    $qr = Site::media(setting('community.payment'));
@endphp
@if ($qr)
    <img src="{{ $qr }}" alt="दान के लिए भुगतान QR कोड">
@endif
<dl>
    @foreach ($bank as $label => $value)
        <div><dt>{{ $label }}</dt><dd translate="no">{{ $value }}</dd></div>
    @endforeach
</dl>
<button class="btn" type="button" data-copy="{{ collect($bank)->map(fn ($v, $k) => "$k: $v")->implode("\n") }}">बैंक विवरण कॉपी करें</button>
