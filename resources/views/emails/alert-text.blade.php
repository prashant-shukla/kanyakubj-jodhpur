{!! $title !!}

@foreach ($lines as $line)
{!! $line !!}

@endforeach
{!! $button !!}: {!! $link !!}
@if ($offLink)

{!! __('ईमेल सूचनाएँ बंद करें') !!}: {!! $offLink !!}
@endif
