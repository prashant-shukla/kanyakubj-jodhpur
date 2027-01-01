<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Support\CardFile;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** One-tap event replies for logged-in members. */
class MemberEventController extends Controller
{
    public function index()
    {
        return view('account-events', [
            'events' => Event::scheduled()->get(),
            'replies' => Auth::guard('member')->user()->registrations()->get()->keyBy('event_id'),
        ]);
    }

    public function answer(Request $request, Event $event)
    {
        $request->validate(['attending' => 'required|in:yes,no']);
        abort_unless($event->isScheduled(), 404);

        $member = Auth::guard('member')->user();
        $member->registrations()->updateOrCreate(['event_id' => $event->id], [
            'full_name' => $member->full_name,
            'mobile' => $member->mobile,
            'attending' => $request->input('attending') === 'yes',
        ]);

        return redirect('/account/events')->with('success', __('आपका उत्तर दर्ज हो गया है।'));
    }

    /** The event as a calendar file that phones and computers can open. */
    public function calendar(Event $event)
    {
        abort_unless($event->start_date && $event->isScheduled(), 404);

        $day = fn ($date) => Carbon::parse(substr($date, 0, 10), config('samaj.timezone'));
        $last = $event->end_date ?: $event->start_date;

        if ($event->start_time) {
            $start = $day($event->start_date)->setTimeFromTimeString($event->start_time);
            $end = $event->end_time ? $day($last)->setTimeFromTimeString($event->end_time) : $start->copy()->addHours(2);
            $end = $end->gt($start) ? $end : $start->copy()->addHours(2);
            $when = ['DTSTART:'.$start->utc()->format('Ymd\THis\Z'), 'DTEND:'.$end->utc()->format('Ymd\THis\Z')];
        } else {
            $when = ['DTSTART;VALUE=DATE:'.$day($event->start_date)->format('Ymd'), 'DTEND;VALUE=DATE:'.$day($last)->addDay()->format('Ymd')];
        }

        return CardFile::download("event-{$event->id}.ics", 'text/calendar', [
            'BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Kanyakubj Samaj Jodhpur//Events//HI', 'BEGIN:VEVENT',
            "UID:event-{$event->id}@".parse_url(url('/'), PHP_URL_HOST),
            'DTSTAMP:'.now()->utc()->format('Ymd\THis\Z'),
            ...$when,
            'SUMMARY:'.CardFile::text($event->title),
            'LOCATION:'.CardFile::text($event->venue),
            'DESCRIPTION:'.CardFile::text($event->description),
            'END:VEVENT', 'END:VCALENDAR',
        ]);
    }
}
