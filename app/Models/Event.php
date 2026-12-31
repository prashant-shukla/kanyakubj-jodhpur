<?php

namespace App\Models;

use App\Support\Site;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Event extends Model
{
    use HasFactory;

    protected $fillable = [
        'image',
        'venue',
        'title',
        'start_date',
        'end_date',
        'description',
        'start_time',
        'end_time',
        'speaker_chief_guest',
    ];

    public function registrations()
    {
        return $this->hasMany(EventRegistration::class);
    }

    public function galleries()
    {
        return $this->hasMany(Gallery::class);
    }

    public function scopeUpcoming($query)
    {
        return $query->where(fn ($query) => $query->whereNull('end_date')->orWhereDate('end_date', '>=', Site::now()->toDateString()))
            ->orderByRaw('start_date is null')
            ->orderBy('start_date');
    }

    public function scopePast($query)
    {
        return $query->whereNotNull('end_date')->whereDate('end_date', '<', Site::now()->toDateString())->orderByDesc('start_date');
    }
}
