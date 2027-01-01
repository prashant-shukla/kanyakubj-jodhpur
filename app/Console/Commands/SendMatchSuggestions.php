<?php

namespace App\Console\Commands;

use App\Models\MatchMark;
use App\Models\MatchProfile;
use App\Models\Member;
use App\Support\MemberAlert;
use App\Support\Site;
use Illuminate\Console\Command;

/** Once a week: how many marriage profiles were added or changed that fit the family's own candidates. */
class SendMatchSuggestions extends Command
{
    protected $signature = 'members:match-suggestions';

    protected $description = 'Email families about new marriage profiles that fit their preferences';

    public function handle(): int
    {
        $sent = 0;
        $families = ! Site::has('matrimonial') ? collect() : Member::paid()->where('is_active', true)
            ->whereNotNull('email_verified_at')->where('email_alerts', true)
            ->whereIn('id', MatchProfile::where('status', 'approved')->select('member_id'))->get();

        foreach ($families as $member) {
            $new = MatchProfile::visibleTo($member)->where('reviewed_at', '>=', now()->subWeek())
                ->whereNotIn('id', MatchMark::where('member_id', $member->id)->select('profile_id'))->get();
            $own = $member->matchProfiles()->where('status', 'approved')->get();
            $count = $new->filter(fn (MatchProfile $profile) => $own->contains(fn (MatchProfile $candidate) => $candidate->gender !== $profile->gender
                && $candidate->gotra !== $profile->gotra && ($candidate->matchPercent($profile) ?? 100) >= 60))->count();

            if ($count) {
                MemberAlert::matchSuggestions($member, $count);
                $sent++;
            }
        }

        $this->info("$sent emails queued.");

        return self::SUCCESS;
    }
}
