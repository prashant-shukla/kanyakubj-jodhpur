{{-- Message, follow and number request. $links are this member's own links to people, by type and person. --}}
@php
    $asked = ($links['number'] ?? collect())->get($person->id);
    $follows = ($links['follow'] ?? collect())->has($person->id);
    $mobile = $person->sharedMobile() ?? ($asked?->status === 'accepted' ? $person->mobile : null);
@endphp
<div class="acts">
    @if (($links['block'] ?? collect())->has($person->id))
        <form action="{{ url("account/members/{$person->id}/block") }}" method="POST">@csrf<button class="act" type="submit">@svg('heroicon-o-no-symbol', 'ico') {{ __('ब्लॉक हटाएँ') }}</button></form>
    @else
        <a class="act" href="{{ url("account/messages/{$person->id}") }}">@svg('heroicon-o-chat-bubble-left-right', 'ico') {{ __('संदेश भेजें') }}</a>
        @if ($mobile)
            <a class="act" href="tel:+91{{ $mobile }}">@svg('heroicon-o-phone', 'ico') {{ __('फ़ोन करें') }}</a>
        @elseif ($asked && ! $asked->canAskAgain())
            <span class="act off">@svg('heroicon-o-clock', 'ico') {{ __('नंबर माँगा गया') }}</span>
        @else
            <form action="{{ url("account/members/{$person->id}/number") }}" method="POST">@csrf<button class="act" type="submit">@svg('heroicon-o-phone', 'ico') {{ __('नंबर माँगें') }}</button></form>
        @endif
        <form action="{{ url("account/members/{$person->id}/follow") }}" method="POST">@csrf<button @class(['act', 'on' => $follows]) type="submit" aria-pressed="{{ $follows ? 'true' : 'false' }}">@svg($follows ? 'heroicon-s-star' : 'heroicon-o-star', 'ico') {{ $follows ? __('फ़ॉलो कर रहे हैं') : __('फ़ॉलो करें') }}</button></form>
    @endif
</div>
