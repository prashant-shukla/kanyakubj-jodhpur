@php use App\Support\Site; @endphp
<ul class="facts">
    @if ($event->end_date !== $event->start_date)
        <li>@svg('heroicon-o-calendar-days', 'ico') {{ Site::dateRange($event->start_date, $event->end_date) }}</li>
    @endif
    <li>@svg('heroicon-o-clock', 'ico') {{ Site::time($event->start_time) }} – {{ Site::time($event->end_time) }}</li>
    <li>@svg('heroicon-o-map-pin', 'ico') {{ $event->venue }}</li>
    @if ($event->speaker_chief_guest)
        <li>@svg('heroicon-o-user', 'ico') {{ __('मुख्य अतिथि') }}: {{ $event->speaker_chief_guest }}</li>
    @endif
</ul>
