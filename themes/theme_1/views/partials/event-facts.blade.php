@php
    use App\Support\Site;
    $dates = Site::dateRange($event->start_date, $event->end_date);
    $times = collect([Site::time($event->start_time), Site::time($event->end_time)])->filter()->implode(' – ');
    $showDates = $dates && (! $event->start_date || ($event->end_date && $event->end_date != $event->start_date));
@endphp
<ul class="facts">
    @if ($showDates)
        <li>@svg('heroicon-o-calendar-days', 'ico') {{ $dates }}</li>
    @endif
    @if ($times)
        <li>@svg('heroicon-o-clock', 'ico') {{ $times }}</li>
    @endif
    <li>@svg('heroicon-o-map-pin', 'ico') {{ $event->venue }}</li>
    @if ($event->speaker_chief_guest)
        <li>@svg('heroicon-o-user', 'ico') {{ __('मुख्य अतिथि') }}: {{ $event->speaker_chief_guest }}</li>
    @endif
</ul>
