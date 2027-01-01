<?php

namespace App\Console\Commands;

use App\Models\Member;
use App\Support\MemberAlert;
use App\Support\Site;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

/** 30 and 7 days before an annual membership ends, and once after it ended. A day without cron only delays a reminder. */
class SendRenewalReminders extends Command
{
    protected $signature = 'members:renewal-reminders';

    protected $description = 'Email annual members whose membership ends soon or has just ended';

    public function handle(): int
    {
        $today = Carbon::parse(Site::now()->toDateString());
        $sent = 0;

        Member::where('is_active', true)->where('membership_plan', 'annual')
            ->whereBetween('membership_until', [$today->copy()->subDays(7)->toDateString(), $today->copy()->addDays(30)->toDateString()])
            ->whereNotNull('email_verified_at')->where('email_alerts', true)
            ->each(function (Member $member) use ($today, &$sent) {
                $until = substr((string) $member->membership_until, 0, 10);
                $left = (int) $today->diffInDays(Carbon::parse($until));
                $mark = "$until|".($left < 0 ? 'ended' : ($left <= 7 ? 7 : 30));

                if ($member->renewal_alert !== $mark) {
                    $member->updateQuietly(['renewal_alert' => $mark]);
                    MemberAlert::renewal($member, $left < 0);
                    $sent++;
                }
            });

        $this->info("$sent reminders queued.");

        return self::SUCCESS;
    }
}
