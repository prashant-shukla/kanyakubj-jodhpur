<?php

namespace App\Http\Controllers;

use App\Models\Event;
use Illuminate\Http\Request;

class GalleryController extends Controller
{
    public function index(Request $request)
    {
        // Only events that actually have photos are worth offering as a filter.
        $events = Event::has('galleries')->with('galleries')->orderByDesc('start_date')->get();
        // Query values arrive trimmed, but a saved title may have a stray space at the end.
        $selected = $events->first(fn ($event) => trim($event->title) === $request->query('event')) ?? $events->first();

        return view('gallery', [
            'events' => $events,
            'selected' => $selected,
            'photos' => $selected ? $selected->galleries->pluck('images')->flatten()->filter()->values() : collect(),
        ]);
    }
}
