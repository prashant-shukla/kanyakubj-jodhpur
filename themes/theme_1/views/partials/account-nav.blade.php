@php use App\Support\Site; $badges = array_filter(['account/messages' => auth('member')->user()->waitingCount(), 'account/matrimonial' => auth('member')->user()->waitingInterests()]); @endphp
<nav class="tabs" aria-label="{{ __('मेरा खाता') }}">
    @foreach (array_filter(['account' => __('मेरी जानकारी'), 'account/members' => __('सदस्य'), 'account/messages' => __('मेरे संदेश'), 'account/matrimonial' => Site::has('matrimonial') ? __('विवाह संबंध') : null, 'account/business' => Site::has('business') ? __('मेरा व्यापार') : null, 'account/membership' => __('सदस्यता'), 'account/events' => __('कार्यक्रम'), 'account/password' => __('पासवर्ड')]) as $path => $label)
        <a href="{{ url($path) }}" @if ($path === 'account' ? request()->is('account', 'account/edit') : request()->is($path, "$path/*")) aria-current="page" @endif>{{ $label }}@if ($badges[$path] ?? 0) <span class="count">{{ $badges[$path] }}<span class="sr"> {{ __('नए') }}</span></span>@endif</a>
    @endforeach
</nav>
@if (session('success'))
    <p class="notice" role="status">@svg('heroicon-o-check-circle', 'ico') {{ session('success') }}</p>
@endif
@if (session('error'))
    <p class="notice bad" role="alert">@svg('heroicon-o-exclamation-circle', 'ico') {{ session('error') }}</p>
@endif
