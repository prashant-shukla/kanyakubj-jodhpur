<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Follow, block or number request, from member_id towards other_id. */
class MemberLink extends Model
{
    protected $fillable = ['member_id', 'other_id', 'type', 'status'];

    public function member()
    {
        return $this->belongsTo(Member::class);
    }

    public function other()
    {
        return $this->belongsTo(Member::class, 'other_id');
    }

    /** A declined request looks unanswered to the person who asked, and may be repeated after 30 days. */
    public function canAskAgain(): bool
    {
        return $this->status === 'declined' && $this->updated_at->lt(now()->subDays(30));
    }
}
