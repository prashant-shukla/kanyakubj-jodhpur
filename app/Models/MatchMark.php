<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One row for each member who opened a profile. The mark says whether they saved it or set it aside. */
class MatchMark extends Model
{
    protected $fillable = ['member_id', 'profile_id', 'mark'];
}
