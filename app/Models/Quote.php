<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Quote extends Model
{
    use HasFactory;

    protected $fillable = [
        'quote',
        'author',
    ];

    /** The saying without stray quotation marks, and its "(अर्थ: …)" explanation if it has one. */
    public function parts(): array
    {
        [$saying, $meaning] = array_pad(explode('(अर्थ:', $this->quote, 2), 2, null);
        $clean = fn (?string $text) => preg_replace('/^[\s"“”]+|[\s"“”]+$/u', '', (string) $text);

        return [$clean($saying), $meaning === null ? null : preg_replace('/\)$/u', '', $clean($meaning))];
    }
}
