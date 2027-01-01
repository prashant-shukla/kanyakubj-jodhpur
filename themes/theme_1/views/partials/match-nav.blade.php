{{-- Pages of the matrimonial section. $at: all, saved, skipped or mine --}}
<nav class="acts sub" aria-label="{{ __('विवाह संबंध') }}">
    @foreach (['all' => ['', __('सभी प्रोफ़ाइल'), 'heroicon-o-users'], 'saved' => ['?list=saved', __('सहेजी हुई'), 'heroicon-o-bookmark'], 'mine' => ['/mine', __('मेरी प्रोफ़ाइल और रुचियाँ'), 'heroicon-o-heart']] as $key => [$path, $label, $icon])
        <a @class(['act', 'on' => $at === $key]) href="{{ url('account/matrimonial').$path }}" @if ($at === $key) aria-current="page" @endif>@svg($icon, 'ico') {{ $label }}@if ($key === 'saved' && ($saved ?? 0)) ({{ $saved }})@endif @if ($key === 'mine' && ($n = auth('member')->user()->waitingInterests()))<span class="count">{{ $n }}<span class="sr"> {{ __('नए') }}</span></span>@endif</a>
    @endforeach
    <a class="act" href="{{ url('account/matrimonial/new') }}">@svg('heroicon-o-plus', 'ico') {{ __('प्रोफ़ाइल बनाएँ') }}</a>
</nav>
