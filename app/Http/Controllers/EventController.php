<?php

namespace App\Http\Controllers;

use App\Models\Event;

class EventController extends Controller
{
    public function index()
    {
        return view('events', [
            'upcomingevents' => Event::upcoming()->get(),
            'pastevents' => Event::past()->withCount('galleries')->get(),
        ]);
    }
}
