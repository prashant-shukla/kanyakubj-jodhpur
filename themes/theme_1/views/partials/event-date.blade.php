@if ($event->start_date)
    @php $start = \Carbon\Carbon::parse($event->start_date); @endphp
    <div class="date"><b>{{ $start->format('j') }}</b>{{ $start->translatedFormat('M Y') }}</div>
@endif
