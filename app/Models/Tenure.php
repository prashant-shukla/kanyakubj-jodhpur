<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Tenure extends Model
{
    use HasFactory;

    protected $fillable = ['title', 'description', 'status'];

    protected $casts = ['status' => 'boolean'];

    public function committeeMembers()
    {
        return $this->hasMany(CommitteeMember::class);
    }
}
