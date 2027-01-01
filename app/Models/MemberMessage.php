<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A private message from one approved member to another. */
class MemberMessage extends Model
{
    protected $fillable = ['from_id', 'to_id', 'body', 'read_at'];

    protected $casts = ['read_at' => 'datetime'];

    public function scopeBetween($query, int $one, int $two)
    {
        return $query->where(fn ($query) => $query
            ->where(fn ($q) => $q->where('from_id', $one)->where('to_id', $two))
            ->orWhere(fn ($q) => $q->where('from_id', $two)->where('to_id', $one)));
    }
}
