<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Member extends Model
{
    use HasFactory;

    public const GOTRAS = [
        'kashyap' => 'कश्यप / Kashyap',
        'bhardwaj' => 'भरद्वाज / Bhardwaj',
        'shandilya' => 'शांडिल्य / Shandilya',
        'saankrit' => 'सांकृत / Saankrit',
        'katyayan' => 'कात्यायन / Katyayan',
        'upmanyu' => 'उपमन्यु / Upmanyu',
        'kaashyap' => 'काश्यप / Kaashyap',
        'dhananjaya' => 'धनंजय / Dhananjaya',
        'kavistha' => 'कविष्ठा / Kavistha',
        'gautam' => 'गौतम / Gautam',
        'garg' => 'गर्ग / Garg',
        'bhaardwaj' => 'भारद्वाज / Bhaardwaj',
        'kaushik' => 'कौशिक / Kaushik',
        'vashishtha' => 'वशिष्ठ / Vashishtha',
        'vatsa' => 'वत्स / Vatsa',
        'parashar' => 'पराशर / Parashar',
    ];

    public const RELATIONS = [
        'father' => 'पिता / Father',
        'mother' => 'माता / Mother',
        'son' => 'पुत्र / Son',
        'daughter' => 'पुत्री / Daughter',
        'spouse' => 'जीवनसाथी / Spouse',
        'brother' => 'भाई / Brother',
        'sister' => 'बहन / Sister',
        'grandson' => 'पोता / Grand Son',
        'granddaughter' => 'पोती / Grand Daughter',
        'daughterinlaw' => 'बहू / Daughter in law',
    ];

    public const MARITAL_STATUSES = [
        'married' => 'विवाहित / Married',
        'unmarried' => 'अविवाहित / Unmarried',
        'divorced' => 'तलाकशुदा / Divorced',
        'widowed' => 'विधवा / विदुर / Widowed',
    ];

    public const BLOOD_GROUPS = [
        'A+' => 'A+', 'A-' => 'A-', 'B+' => 'B+', 'B-' => 'B-',
        'O+' => 'O+', 'O-' => 'O-', 'AB+' => 'AB+', 'AB-' => 'AB-',
    ];

    /** The only columns the public pages may load. Everything else is for admins. */
    public const PUBLIC_COLUMNS = ['id', 'first_name', 'last_name', 'avatar', 'gotra', 'aspad', 'occupation'];

    protected $guarded = [];

    protected $casts = [
        'other_members' => 'array',
        'is_active' => 'boolean',
    ];

    protected static function booted(): void
    {
        // Both are optional in the forms but NOT NULL in the table.
        static::saving(function (Member $member) {
            $member->avatar ??= '';
            $member->blood_group ??= '';
        });
    }

    public function getFullNameAttribute(): string
    {
        return trim("{$this->first_name} {$this->last_name}");
    }

    public function getGotraLabelAttribute(): ?string
    {
        return self::GOTRAS[$this->gotra] ?? $this->gotra;
    }
}
