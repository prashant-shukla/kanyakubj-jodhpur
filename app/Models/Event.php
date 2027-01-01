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
        'show_as',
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
        return $query->finished(false)->orderByRaw('start_date is null')->orderBy('start_date');
    }

    /** Upcoming for certain: it has a date, or an admin marked it as upcoming. An event nobody dated may be long over. */
    public function scopeScheduled($query)
    {
        return $query->upcoming()->where(fn ($query) => $query
            ->where('show_as', 'upcoming')->orWhereNotNull('start_date')->orWhereNotNull('end_date'));
    }

    public function isScheduled(): bool
    {
        return ! $this->isPast() && ($this->show_as === 'upcoming' || filled($this->start_date) || filled($this->end_date));
    }

    public function scopePast($query)
    {
        return $query->finished()->orderByDesc('start_date');
    }

    /** The admin's choice wins. On "auto", an event is over once its last known date has passed; without dates it stays upcoming. */
    public function scopeFinished($query, bool $finished = true)
    {
        $today = Site::now()->toDateString();

        return $query->where(fn ($query) => $query
            ->where('show_as', $finished ? 'past' : 'upcoming')
            ->orWhere(fn ($query) => $query->where('show_as', 'auto')->whereRaw(
                $finished ? 'date(coalesce(end_date, start_date)) < ?' : '(coalesce(end_date, start_date) is null or date(coalesce(end_date, start_date)) >= ?)',
                [$today],
            )));
    }

    /** The same rule as scopeFinished, for one loaded event. */
    public function isPast(): bool
    {
        $last = $this->end_date ?? $this->start_date;

        return match ($this->show_as) {
            'past' => true,
            'upcoming' => false,
            default => $last && substr($last, 0, 10) < Site::now()->toDateString(),
        };
    }
}
