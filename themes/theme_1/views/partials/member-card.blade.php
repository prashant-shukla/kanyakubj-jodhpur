{{-- The membership card on screen, both sides; pdf/card is the printable one --}}
@php use App\Support\Site; $back = $member->cardBack(); @endphp
<div class="id-card {{ $member->is_active ? '' : 'waiting' }}">
    <div class="top">
        <img class="figure" src="{{ Site::logo() }}" alt="">
        <div><b>{{ Site::name() }}</b><small>{{ __('रजि. नं. 01 / 93, जोधपुर') }}</small></div>
    </div>
    <div class="main">
        <div class="pic">
            @if ($member->avatar)
                <img src="{{ Site::media($member->avatar) }}" alt="">
            @else
                <span class="initial" aria-hidden="true">{{ grapheme_substr($member->first_name, 0, 1) }}</span>
            @endif
            <b class="no" translate="no">{{ $member->member_no }}</b>
        </div>
        <div class="who">
            <b class="name">{{ $member->full_name }}</b>
            <dl>
                @foreach ($member->cardFront() as $label => $value)
                    <div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>
                @endforeach
            </dl>
        </div>
    </div>
    <div class="foot-line">{{ $member->membershipLabel() ?? __('सदस्यता कार्ड') }}</div>
    @unless ($member->is_active)<span class="stamp">{{ __('स्वीकृति लंबित') }}</span>@endunless
</div>
<div class="id-card back">
    <div class="main">
        <dl>
            @foreach ($back as $label => $value)
                <div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>
            @endforeach
        </dl>
        @if ($member->is_active)
            <div class="scan" role="img" aria-label="{{ __('सदस्यता जाँचने के लिए स्कैन करें') }}">{!! Site::qr($member->cardUrl()) !!}<small>{{ __('सदस्यता जाँचने के लिए स्कैन करें') }}</small></div>
        @endif
    </div>
    <div class="contact">
        <b>{{ __('यह कार्ड मिलने पर कृपया समाज को लौटाएँ') }}</b>
        @if (Site::address())<small>{{ Site::address() }}</small>@endif
        <small>{{ implode(' · ', array_slice(Site::phones(), 0, 2)) }}</small>
    </div>
</div>
