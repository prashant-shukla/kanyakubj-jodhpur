{{-- The 36 guna points between one of the viewer's candidates and this profile --}}
@php use App\Support\Gunas; use App\Support\Site; $guna = $candidate->gunas($profile); @endphp
<div class="fits gunas">
    @if ($guna)
        <h2>{{ __(':name के साथ गुण मिलान: :points / 36', ['name' => $candidate->first_name, 'points' => Gunas::show($guna['total'])]) }}</h2>
        <div class="bar" aria-hidden="true"><span style="width:{{ round($guna['total'] / 36 * 100) }}%"></span></div>
        <p>{{ $guna['total'] >= Gunas::ENOUGH ? __('आम तौर पर 18 या अधिक गुण विवाह के लिए ठीक माने जाते हैं।') : __('यह 18 से कम है। आम तौर पर विवाह के लिए कम से कम 18 गुण देखे जाते हैं।') }}</p>
        @foreach ($guna['notes'] as $note)<p class="dosh">@svg('heroicon-o-exclamation-triangle', 'ico') {{ $note }}</p>@endforeach
        <details class="bio"><summary>{{ __('आठों कूट देखें') }}</summary>
            <dl class="record">@foreach ($guna['points'] as $key => $points)<div><dt>{{ Site::label(Gunas::NAMES[$key]) }}</dt><dd>{{ Gunas::show($points) }} / {{ Gunas::MAX[$key] }}</dd></div>@endforeach</dl>
        </details>
        <small>{{ __('यह परिवारों की दी हुई राशि और नक्षत्र से निकाला गया है। अलग परंपराओं में अंक थोड़े बदल सकते हैं, इसलिए निर्णय से पहले अपने पंडित जी से पूरी कुंडली मिलवाएँ।') }}</small>
    @else
        <h2>{{ __(':name के साथ गुण मिलान', ['name' => $candidate->first_name]) }}</h2>
        @if (! $candidate->star())<p>{{ __(':name की राशि और नक्षत्र भरें, तब 36 गुणों का मिलान दिखेगा।', ['name' => $candidate->first_name]) }} <a href="{{ url("account/matrimonial/{$candidate->id}/edit") }}#kundali">{{ __('अभी भरें') }}</a></p>
        @else<p>{{ __('इस परिवार ने अभी पूरी राशि और नक्षत्र नहीं भरे हैं।') }}</p>@endif
    @endif
</div>
