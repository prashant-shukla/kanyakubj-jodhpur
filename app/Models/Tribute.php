<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Tribute extends Model
{
    use HasFactory;

    protected $fillable = ['image', 'name', 'd_o_b', 'd_o_d', 'description', 'is_approved'];

    protected $casts = ['is_approved' => 'boolean'];

    /** Birth and passing dates when both are known, otherwise only the date of passing. */
    public function lifespan(): string
    {
        return collect([$this->d_o_b, $this->d_o_d])->filter()
            ->map(fn ($date) => Carbon::parse($date)->translatedFormat('j F Y'))
            ->implode(' – ');
    }

    public function scopeApproved($query)
    {
        return $query->where('is_approved', true);
    }
}
