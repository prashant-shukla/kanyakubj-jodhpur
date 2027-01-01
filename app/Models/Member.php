<?php

namespace App\Models;

use App\Support\Site;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;

class Member extends Authenticatable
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

    protected $hidden = ['password'];

    /** There is no "remember me", so no token column. */
    protected $rememberTokenName = '';

    protected $casts = [
        'other_members' => 'array',
        'is_active' => 'boolean',
        'password' => 'hashed',
    ];

    protected static function booted(): void
    {
        // Both are optional in the forms but NOT NULL in the table.
        static::saving(function (Member $member) {
            $member->avatar ??= '';
            $member->blood_group ??= '';
        });

        // Built from the row id, so it is unique and never changes.
        static::created(function (Member $member) {
            $member->member_no = sprintf('KKBJ-%05d', $member->id);
            $member->saveQuietly();
        });
    }

    /** The date of birth as DDMMYYYY. It works until the member sets a password, and again after an admin reset. */
    public function defaultPassword(): string
    {
        return Carbon::parse($this->dob)->format('dmY');
    }

    public function usesDefaultPassword(): bool
    {
        return $this->password === null;
    }

    public function passwordMatches(string $password): bool
    {
        return $this->usesDefaultPassword()
            // 01/01/1980 and 01-01-1980 are accepted as well
            ? hash_equals($this->defaultPassword(), preg_replace('/\D/', '', $password))
            : Hash::check($password, $this->password);
    }

    /** Changes whenever the password does, so that open sessions can be ended. */
    public function passwordStamp(): string
    {
        return hash('sha256', (string) $this->password);
    }

    /** Everything the member filled in about themselves, labelled, without the empty fields. Private: for the member only. */
    public function details(): array
    {
        return array_filter([
            __('सदस्य आईडी') => $this->member_no,
            Site::label('जन्मतिथि / Date of Birth') => Site::date($this->dob),
            Site::label('पिता का नाम / Father\'s Name') => $this->father_name,
            Site::label('मोबाइल नंबर / Mobile') => $this->mobile,
            Site::label('व्यवसाय / Occupation') => $this->occupation,
            Site::label('गोत्र / Gotra') => Site::label($this->gotra_label),
            Site::label('अस्पद / Aspad') => $this->aspad,
            Site::label('ब्लड ग्रुप / Blood Group') => $this->blood_group,
            Site::label('फोन नंबर (निवास) / Resident Phone') => $this->resident_phone,
            Site::label('निवास पता / Residential Address') => $this->residential_address,
            Site::label('कार्यालय पता / Office Address') => $this->office_address,
            Site::label('फोन नंबर (कार्यालय) / Office Phone') => $this->office_phone,
        ]);
    }

    /** The same for one entry of other_members. */
    public static function familyDetails(array $person): array
    {
        return array_filter([
            Site::label('मुखिया से संबंध / Relation with Head') => Site::label(self::RELATIONS[$person['relation'] ?? ''] ?? null),
            Site::label('वैवाहिक स्थिति / Marital Status') => Site::label(self::MARITAL_STATUSES[$person['maritial_status'] ?? ''] ?? null),
            Site::label('जन्मतिथि / Date of Birth') => Site::date($person['dob'] ?? null),
            Site::label('शैक्षणिक योग्यता / Education') => $person['education_qualification'] ?? null,
            Site::label('व्यवसाय / Occupation') => $person['occupation'] ?? null,
            Site::label('ब्लड ग्रुप / Blood Group') => $person['blood_group'] ?? null,
            Site::label('अन्य विवरण / Other Details') => $person['other'] ?? null,
        ]);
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
