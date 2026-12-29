<?php

namespace App\Http\Controllers;

use App\Models\Achiever;
use Illuminate\Http\Request;

class AchieverController extends Controller
{
    public function index(Request $request)
    {
        $years = Achiever::distinct()->orderByDesc('year')->pluck('year');
        $selectedYear = $request->query('year', $years->first());

        return view('achievers', [
            'years' => $years,
            'selectedYear' => $selectedYear,
            'achievers' => Achiever::where('year', $selectedYear)->orderBy('name')->get(),
        ]);
    }
}
