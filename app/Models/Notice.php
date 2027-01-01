<?php

namespace App\Models;

use App\Support\Site;
use Illuminate\Database\Eloquent\Model;

/** A message from the committee, shown to approved members on their account page. */
class Notice extends Model
{
    protected $fillable = ['title', 'body', 'show_until', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function scopeCurrent($query)
    {
        return $query->where('is_active', true)
            ->where(fn ($query) => $query->whereNull('show_until')->orWhereDate('show_until', '>=', Site::now()->toDateString()))
            ->latest('id');
    }
}
