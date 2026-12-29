<?php

namespace App\Http\Controllers;

use App\Models\CommunityImpact;
use App\Models\HistoricalPhoto;

class AboutController extends Controller
{
    public function index()
    {
        return view('about', [
            'impactsByYear' => CommunityImpact::orderByDesc('year')->get()->groupBy('year'),
            'historical_photos' => HistoricalPhoto::all(),
        ]);
    }
}
