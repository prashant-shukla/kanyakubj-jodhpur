<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A member telling the committee that something is wrong with a marriage profile. */
class MatchReport extends Model
{
    public const REASONS = [
        'false' => 'जानकारी गलत है / The details are not true', 'married' => 'विवाह हो चुका है / Already married',
        'behaviour' => 'अनुचित व्यवहार / Bad behaviour', 'other' => 'कुछ और / Something else',
    ];

    protected $fillable = ['member_id', 'profile_id', 'reason', 'details', 'handled_at'];

    protected $casts = ['handled_at' => 'datetime'];

    public function member()
    {
        return $this->belongsTo(Member::class);
    }
}
