<?php

namespace App\Http\Controllers;

use App\Models\Tribute;
use Illuminate\Http\Request;

class TributeController extends Controller
{
    public function index(Request $request)
    {
        // Grouped in PHP: YEAR() is MySQL-only and breaks on SQLite.
        $years = Tribute::approved()->pluck('d_o_d')->map(fn ($date) => substr($date, 0, 4))->unique()->sortDesc()->values();
        $selectedYear = (string) $request->query('year', $years->first());

        return view('tribute', [
            'years' => $years,
            'selectedYear' => $selectedYear,
            'tributes' => $selectedYear !== '' ? Tribute::approved()->whereYear('d_o_d', $selectedYear)->orderByDesc('d_o_d')->get() : collect(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'd_o_b' => 'required|date|before_or_equal:today',
            'd_o_d' => 'required|date|before_or_equal:today|after_or_equal:d_o_b',
            'description' => 'required|string|max:1000',
            'image' => 'required|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        $validated['image'] = $request->file('image')->store('tributes', 'public');

        // Shown on the site only after an admin approves it.
        Tribute::create([...$validated, 'is_approved' => false]);

        return redirect('/tribute')->with('success', __('आपकी श्रद्धांजलि प्राप्त हुई। समिति की स्वीकृति के बाद यह वेबसाइट पर दिखेगी। धन्यवाद।'));
    }
}
