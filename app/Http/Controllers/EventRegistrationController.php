<?php

namespace App\Http\Controllers;

use App\Models\EventRegistration;
use Illuminate\Http\Request;

class EventRegistrationController extends Controller
{
    public function storeForm(Request $request)
    {
        $validated = $request->validate([
            'event_id' => 'required|exists:events,id',
            'full_name' => 'required|string|max:255',
            'mobile' => ['required', 'regex:/^[6-9]\d{9}$/'],
            'comments' => 'nullable|string|max:1000',
            'attending' => 'required|in:yes,no',
        ]);

        EventRegistration::create([
            ...$validated,
            'attending' => $validated['attending'] === 'yes',
        ]);

        return redirect('/events')->with('success', __('धन्यवाद! आपका पंजीकरण दर्ज हो गया है।'));
    }
}
