<?php

namespace App\Http\Controllers;

use App\Models\Achiever;
use Illuminate\Http\Request;

class AchieverController extends Controller
{
    public function index(Request $request)
    {
        $years = Achiever::approved()->distinct()->orderByDesc('year')->pluck('year');
        $selectedYear = $request->query('year', $years->first());

        return view('achievers', [
            'years' => $years,
            'selectedYear' => $selectedYear,
            'achievers' => $selectedYear ? Achiever::approved()->where('year', $selectedYear)->orderBy('name')->get() : collect(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'field' => 'required|string|max:255',
            'year' => 'required|integer|min:1950|max:2100',
            'description' => 'required|string|max:1000',
            'image' => 'required|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        $validated['image'] = $request->file('image')->store('achievers', 'public');

        // Shown on the site only after an admin approves it.
        Achiever::create([...$validated, 'is_approved' => false]);

        return redirect('/achievers')->with('success', __('आपकी उपलब्धि प्राप्त हुई। समिति की स्वीकृति के बाद यह वेबसाइट पर दिखेगी। धन्यवाद।'));
    }
}
