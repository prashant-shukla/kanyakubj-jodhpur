{{-- Buttons for one interest. $theyAsked: the other family sent it. --}}
@if ($theyAsked || $interest->status !== 'declined')
    <form action="{{ url("account/matrimonial/interests/{$interest->id}") }}" method="POST">@csrf
        @if ($theyAsked && $interest->status !== 'accepted')<button class="btn small" name="answer" value="accept">{{ __('स्वीकार करें') }}</button>@endif
        @if ($theyAsked && $interest->status !== 'declined')<button class="btn ghost small" name="answer" value="decline">{{ $interest->status === 'accepted' ? __('संपर्क बंद करें') : __('मना करें') }}</button>@endif
        @if (! $theyAsked)<button class="btn ghost small" name="answer" value="withdraw">{{ $interest->status === 'accepted' ? __('संपर्क बंद करें') : __('रुचि वापस लें') }}</button>@endif
    </form>
@endif
