<?php

namespace App\Jobs;

use App\Mail\MemberAlertMail;
use App\Models\Member;
use App\Support\MemberAlert;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

/** Sends one email in the background. The member's choice is checked again here, as it may have changed meanwhile. */
class SendMemberAlert implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public array $backoff = [60, 300];

    /** @param  array{title: string, lines: array<int, string>, button: string, path?: string}  $text */
    public function __construct(private int $memberId, private array $text, private bool $confirmation = false) {}

    public function handle(): void
    {
        $member = Member::find($this->memberId);

        if (! $member?->email || ($this->confirmation ? $member->email_verified_at : ! $member->wantsAlerts())) {
            return;
        }

        Mail::to($member->email)->locale($member->lang)->send(new MemberAlertMail(
            $this->text['title'],
            $this->text['lines'],
            $this->text['button'],
            $this->confirmation ? MemberAlert::link($member, 'confirm') : MemberAlert::site($this->text['path']),
            $this->confirmation ? null : MemberAlert::link($member, 'off'),
        ));
    }
}
