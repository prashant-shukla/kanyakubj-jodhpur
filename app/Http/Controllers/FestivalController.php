<?php

namespace App\Http\Controllers;

use App\Support\Festivals;
use Illuminate\Http\Request;

class FestivalController extends Controller
{
    public function index(Request $request)
    {
        $type = in_array($request->query('type'), ['festival', 'vrat'], true) ? $request->query('type') : null;
        $days = collect(Festivals::upcoming())->when($type, fn ($days) => $days->where('type', $type))->values();
        $next = $days->first();

        return view('festivals', [
            'type' => $type,
            'next' => $next ? $days->filter(fn (array $day) => $day['date']->equalTo($next['date']))->values() : collect(),
            'months' => $days->groupBy(fn (array $day) => $day['date']->format('Y-m'))
                ->map(fn ($month) => $month->groupBy(fn (array $day) => $day['date']->toDateString())),
        ]);
    }
}
