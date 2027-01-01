{{-- Save a profile or set it aside. $mark: saved, skipped or null --}}
<form class="acts" action="{{ url("account/matrimonial/{$profile->id}/mark") }}" method="POST">@csrf
    <button @class(['act', 'on' => $mark === 'saved']) name="mark" value="{{ $mark === 'saved' ? 'none' : 'saved' }}" aria-pressed="{{ $mark === 'saved' ? 'true' : 'false' }}">@svg($mark === 'saved' ? 'heroicon-s-bookmark' : 'heroicon-o-bookmark', 'ico') {{ $mark === 'saved' ? __('सहेजी हुई') : __('सहेजें') }}<span class="sr"> {{ $profile->first_name }}</span></button>
    @if ($mark === 'skipped')
        <button class="act" name="mark" value="none">@svg('heroicon-o-arrow-uturn-left', 'ico') {{ __('सूची में वापस लाएँ') }}<span class="sr"> {{ $profile->first_name }}</span></button>
    @else
        <button class="act" name="mark" value="skipped">@svg('heroicon-o-eye-slash', 'ico') {{ __('न दिखाएँ') }}<span class="sr"> {{ $profile->first_name }}</span></button>
    @endif
</form>
