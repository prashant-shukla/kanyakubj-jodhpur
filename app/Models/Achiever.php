<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Achiever extends Model
{
    use HasFactory;

    protected $fillable = ['image', 'name', 'field', 'description', 'year', 'is_approved'];

    protected $casts = ['is_approved' => 'boolean'];

    public function scopeApproved($query)
    {
        return $query->where('is_approved', true);
    }
}
