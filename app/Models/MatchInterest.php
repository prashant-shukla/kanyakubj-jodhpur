<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One candidate's family asking another candidate's family. Contact details open only when it is accepted. */
class MatchInterest extends Model
{
    protected $fillable = ['from_id', 'to_id', 'status', 'message'];

    protected $attributes = ['status' => 'pending'];

    public function from()
    {
        return $this->belongsTo(MatchProfile::class, 'from_id');
    }

    public function to()
    {
        return $this->belongsTo(MatchProfile::class, 'to_id');
    }

    /** Every interest between any two profiles of these two members, in both directions. */
    public function scopeBetweenMembers($query, int $one, int $two)
    {
        $of = fn (int $member) => MatchProfile::where('member_id', $member)->select('id');

        return $query->where(fn ($query) => $query
            ->where(fn ($q) => $q->whereIn('from_id', $of($one))->whereIn('to_id', $of($two)))
            ->orWhere(fn ($q) => $q->whereIn('from_id', $of($two))->whereIn('to_id', $of($one))));
    }
}
