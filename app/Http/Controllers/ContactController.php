<?php

namespace App\Http\Controllers;

use App\Models\ContactUs;
use App\Support\Site;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Throwable;

class ContactController extends Controller
{
    public function index()
    {
        return view('contact');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'fullname' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'phone_number' => 'nullable|string|max:20',
            'subject' => 'required|string|max:255',
            'message' => 'required|string|max:5000',
        ]);

        $contact = ContactUs::create($validated);

        // The message is already saved, so a mail failure must not show the visitor an error.
        try {
            Mail::raw(implode("\n", [
                "Name: {$contact->fullname}",
                "Email: {$contact->email}",
                'Phone: '.($contact->phone_number ?: '-'),
                '',
                $contact->message,
            ]), fn ($mail) => $mail
                ->to(Site::email())
                ->replyTo($contact->email, $contact->fullname)
                ->subject($contact->subject));
        } catch (Throwable $e) {
            report($e);
        }

        return back()->with('success', __('आपका संदेश मिल गया है। हम जल्द ही आपसे संपर्क करेंगे।'));
    }
}
