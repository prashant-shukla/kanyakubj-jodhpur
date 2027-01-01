<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;

class MemberAlertMail extends Mailable
{
    /** @param  array<int, string>  $lines */
    public function __construct(public string $title, public array $lines, public string $button, public string $link, public ?string $offLink = null) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->title);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.alert', text: 'emails.alert-text');
    }

    /** Lets mail apps show their own "unsubscribe" button. */
    public function headers(): Headers
    {
        return new Headers(text: $this->offLink ? ['List-Unsubscribe' => "<{$this->offLink}>", 'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click'] : []);
    }
}
