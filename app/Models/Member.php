<?php

namespace App\Models;

use App\Support\MemberAlert;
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

    /** For lists of members inside the account pages. Show mobile and blood group only through the shared... methods below. */
    public const DIRECTORY_COLUMNS = [...self::PUBLIC_COLUMNS, 'member_no', 'mobile', 'blood_group', 'show_contact', 'blood_donor', 'show_blood', 'dob', 'father_name', 'residential_address', 'is_active', 'membership_plan', 'membership_until'];

    /** Optional fields that the account page reminds members to fill in. */
    private const USEFUL = ['avatar', 'father_name', 'occupation', 'aspad', 'blood_group', 'residential_address', 'other_members'];

    protected $guarded = [];

    protected $hidden = ['password'];

    protected $attributes = ['email_alerts' => true, 'lang' => 'hi'];

    /** There is no "remember me", so no token column. */
    protected $rememberTokenName = '';

    protected $casts = [
        'other_members' => 'array',
        'is_active' => 'boolean',
        'show_contact' => 'boolean',
        'blood_donor' => 'boolean',
        'show_blood' => 'boolean',
        'password' => 'hashed',
        'email_verified_at' => 'datetime',
        'email_alerts' => 'boolean',
    ];

    protected static function booted(): void
    {
        // Both are optional in the forms but NOT NULL in the table.
        static::saving(function (Member $member) {
            $member->avatar ??= '';
            $member->blood_group ??= '';

            // A new address gets nothing until its owner confirms it.
            $member->email = strtolower(trim((string) $member->email)) ?: null;
            if ($member->isDirty('email')) {
                $member->email_verified_at = null;
            }
        });

        static::updated(function (Member $member) {
            if ($member->wasChanged('is_active') && $member->is_active) {
                MemberAlert::memberApproved($member);
            }
        });

        // One by one, so that their private photos are deleted too.
        static::deleting(function (Member $member) {
            $member->matchProfiles->each->delete();
            $member->businesses->each->delete();
        });

        // Built from the row id, so it is unique and never changes.
        static::created(function (Member $member) {
            $member->member_no = sprintf('KKBJ-%05d', $member->id);
            $member->saveQuietly();
        });
    }

    public function updates()
    {
        return $this->hasMany(MemberUpdate::class);
    }

    public function registrations()
    {
        return $this->hasMany(EventRegistration::class);
    }

    public function payments()
    {
        return $this->hasMany(MemberPayment::class);
    }

    public function matchProfiles()
    {
        return $this->hasMany(MatchProfile::class);
    }

    /** Emails go only to a confirmed address. */
    public function wantsAlerts(): bool
    {
        return $this->email && $this->email_verified_at && $this->email_alerts;
    }

    public function businesses()
    {
        return $this->hasMany(Business::class);
    }

    /** Approved by the committee, with a fee that is still valid. */
    public function isPaidMember(): bool
    {
        return $this->is_active && $this->hasPaidMembership();
    }

    public function canUseMatrimonial(): bool
    {
        return Site::has('matrimonial') && $this->isPaidMember();
    }

    /** Interests from other families that wait for an answer, for the badge on the tab. */
    public function waitingInterests(): int
    {
        return ! $this->canUseMatrimonial() ? 0 : MatchInterest::where('status', 'pending')->whereIn('to_id', $this->matchProfiles()->select('id'))
            ->whereIn('from_id', MatchProfile::visibleTo($this)->select('id'))->count();
    }

    /** What this member set towards others: follow, block, number request. */
    public function links()
    {
        return $this->hasMany(MemberLink::class);
    }

    public function hasLink(string $type, Member $other): bool
    {
        return $this->links()->where('type', $type)->where('other_id', $other->id)->exists();
    }

    public function canContact(Member $other): bool
    {
        return $this->is_active && $other->is_active && ! $this->is($other) && ! $this->hasLink('block', $other) && ! $other->hasLink('block', $this);
    }

    /** Shared with everyone, or with this one member after they asked. */
    public function mobileFor(Member $viewer): ?string
    {
        return $this->sharedMobile()
            ?? (MemberLink::where('type', 'number')->where('status', 'accepted')->where('member_id', $viewer->id)->where('other_id', $this->id)->exists() ? $this->mobile : null);
    }

    /** Unread messages and unanswered number requests, for the badge on the tab. */
    public function waitingCount(): int
    {
        return ! $this->is_active ? 0 : MemberMessage::where('to_id', $this->id)->whereNull('read_at')->whereIn('from_id', self::where('is_active', true)->select('id'))->count()
            + MemberLink::where('other_id', $this->id)->where('type', 'number')->where('status', 'pending')->whereIn('member_id', self::where('is_active', true)->select('id'))->count();
    }

    public function scopePaid($query)
    {
        return $query->where(fn ($query) => $query->where('membership_plan', 'lifetime')
            ->orWhere(fn ($query) => $query->where('membership_plan', 'annual')->where('membership_until', '>=', Site::now()->toDateString())));
    }

    public function hasPaidMembership(): bool
    {
        return $this->membership_plan === 'lifetime'
            || ($this->membership_plan === 'annual' && $this->membership_until >= Site::now()->toDateString());
    }

    /** Lifetime members are done. An annual fee can be renewed in its last 60 days, so that nobody pays twice by mistake. */
    public function canPay(string $plan): bool
    {
        return $this->is_active && $this->membership_plan !== 'lifetime'
            && ($plan === 'lifetime' || ! $this->hasPaidMembership() || $this->membership_until <= Site::now()->addDays(60)->toDateString());
    }

    /** "Lifetime member" or "Annual member, until ...". Null without a paid membership. */
    public function membershipLabel(): ?string
    {
        return match (true) {
            ! $this->hasPaidMembership() => null,
            $this->membership_plan === 'lifetime' => __('आजीवन सदस्य'),
            default => __('वार्षिक सदस्य, :date तक', ['date' => Site::date($this->membership_until)]),
        };
    }

    /** Works the membership out again from all paid fees. A renewal starts when the current year ends. */
    public function refreshMembership(): void
    {
        $paid = $this->payments()->where('status', 'paid')->orderBy('paid_at')->orderBy('id')->get();
        $until = null;

        foreach ($paid->where('plan', 'annual') as $payment) {
            $day = Carbon::parse($payment->paid_at->copy()->setTimezone(config('samaj.timezone'))->toDateString());
            $start = $until && $until->gte($day) ? $until->copy()->addDay() : $day;
            $until = $start->copy()->addYearNoOverflow()->subDay();
        }

        $lifetime = $paid->contains('plan', 'lifetime');
        $this->update([
            'membership_plan' => $lifetime ? 'lifetime' : ($until ? 'annual' : null),
            'membership_until' => $lifetime ? null : $until?->toDateString(),
        ]);
    }

    /** The mobile number every approved member may see: only if this member chose to share it. */
    public function sharedMobile(): ?string
    {
        return $this->show_contact || $this->blood_donor ? $this->mobile : null;
    }

    public function sharedBloodGroup(): ?string
    {
        return $this->blood_donor || $this->show_blood ? ($this->blood_group ?: null) : null;
    }

    /**
     * What other approved members see: everything except phone numbers and blood group, which need this member's consent,
     * and the birth year, because the full date of birth is the default password.
     */
    public function sharedDetails(Member $viewer): array
    {
        $phones = $this->show_contact; // offering to donate blood shares the mobile number only

        return array_filter([
            __('सदस्य आईडी') => $this->member_no,
            Site::label('व्यवसाय / Occupation') => $this->occupation,
            Site::label('गोत्र / Gotra') => Site::label($this->gotra_label),
            Site::label('अस्पद / Aspad') => $this->aspad,
            Site::label('पिता का नाम / Father\'s Name') => $this->father_name,
            __('जन्मदिन') => self::birthday($this->dob),
            Site::label('ब्लड ग्रुप / Blood Group') => $this->sharedBloodGroup(),
            Site::label('मोबाइल नंबर / Mobile') => $this->mobileFor($viewer),
            Site::label('फोन नंबर (निवास) / Resident Phone') => $phones ? $this->resident_phone : null,
            Site::label('निवास पता / Residential Address') => $this->residential_address,
            Site::label('कार्यालय पता / Office Address') => $this->office_address,
            Site::label('फोन नंबर (कार्यालय) / Office Phone') => $phones ? $this->office_phone : null,
        ]);
    }

    /** One relative of this member, under the same rules. "Other details" is free text for the committee, so it stays out. */
    public function sharedFamilyDetails(array $person): array
    {
        return array_filter([
            Site::label(self::RELATIONS[$person['relation'] ?? ''] ?? null),
            Site::label(self::MARITAL_STATUSES[$person['maritial_status'] ?? ''] ?? null),
            $person['education_qualification'] ?? null,
            $person['occupation'] ?? null,
            empty($person['dob']) ? null : __('जन्मदिन').' '.self::birthday($person['dob']),
            $this->show_blood ? ($person['blood_group'] ?? null) : null,
        ]);
    }

    /** Front of the membership card. The date of birth stays off it: with the mobile number it is the default login. */
    public function cardFront(): array
    {
        return array_filter([
            __('पिता') => $this->father_name,
            __('गोत्र') => Site::label($this->gotra_label),
            __('अस्पद') => $this->aspad,
            __('व्यवसाय') => $this->occupation,
            __('मोबाइल') => $this->mobile,
            __('ब्लड ग्रुप') => $this->blood_group,
        ]);
    }

    /** Keeps people from finding other cards by counting up the member ID. Depends on APP_KEY: a new key ends all printed QR codes. */
    public function cardCode(): string
    {
        return substr(hash_hmac('sha256', "card:{$this->member_no}", config('app.key')), 0, 16);
    }

    /** What the QR code on the card opens. */
    public function cardUrl(): string
    {
        return url("card/{$this->member_no}/{$this->cardCode()}");
    }

    /** Back of the membership card. */
    public function cardBack(): array
    {
        $family = collect($this->other_members)->map(fn (array $person) => ($person['full_name'] ?? '').
            (($relation = self::RELATIONS[$person['relation'] ?? ''] ?? null) ? ' ('.Site::label($relation).')' : ''));

        return array_filter([
            __('पता') => $this->residential_address,
            __('सदस्यता') => $this->membershipLabel(),
            __('परिवार') => $family->take(5)->implode(', ').($family->count() > 5 ? ' +'.($family->count() - 5) : ''),
            __('पंजीकरण') => $this->created_at ? Site::date($this->created_at->copy()->setTimezone(config('samaj.timezone'))) : null,
        ]);
    }

    /** Day and month only. */
    public static function birthday(mixed $date): ?string
    {
        return $date ? Carbon::parse($date)->translatedFormat('j F') : null;
    }

    /** Days until the next birthday; 0 is today. Someone born on 29 February celebrates on 1 March in other years. */
    public function daysToBirthday(): int
    {
        $today = Carbon::parse(Site::now()->toDateString());
        $born = Carbon::parse($this->dob);
        $next = Carbon::create($today->year, $born->month, $born->day);

        if ($next->lt($today)) {
            $next = Carbon::create($today->year + 1, $born->month, $born->day);
        }

        return (int) $today->diffInDays($next);
    }

    /** Useful details that are still empty. @return array<int, string> */
    public function missingDetails(): array
    {
        $fields = array_intersect_key(MemberUpdate::LABELS, array_flip(self::USEFUL));

        return array_values(array_map(Site::label(...), array_filter($fields, fn (string $field) => ! $this->$field, ARRAY_FILTER_USE_KEY)));
    }

    public function completeness(): int
    {
        // The five required fields are always there.
        $all = count(self::USEFUL) + 5;

        return (int) round(100 * ($all - count($this->missingDetails())) / $all);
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
            Site::label('ईमेल / Email') => $this->email,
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
