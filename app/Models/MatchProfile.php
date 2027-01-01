<?php

namespace App\Models;

use App\Models\Concerns\NeedsApproval;
use App\Support\Gunas;
use App\Support\MemberAlert;
use App\Support\Site;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/** A marriage profile that a paid member keeps for themselves or a relative. Seen only by other paid members, after approval. */
class MatchProfile extends Model
{
    use NeedsApproval;

    public const LIMIT = 5;

    public const GENDERS = ['male' => 'वर / Groom', 'female' => 'वधू / Bride'];

    /** Legal marriage age in India. */
    public const MIN_AGE = ['male' => 21, 'female' => 18];

    public const RELATIONS = [
        'self' => 'स्वयं / Myself', 'son' => 'पुत्र / Son', 'daughter' => 'पुत्री / Daughter', 'brother' => 'भाई / Brother',
        'sister' => 'बहन / Sister', 'relative' => 'अन्य रिश्तेदार / Other relative',
    ];

    public const MARITAL = ['unmarried' => 'अविवाहित / Never married', 'divorced' => 'तलाकशुदा / Divorced', 'widowed' => 'विधवा या विधुर / Widowed'];

    public const MANGLIK = ['no' => 'नहीं / No', 'yes' => 'हाँ / Yes', 'partial' => 'आंशिक / Partial'];

    /** In rising order, because "at least" is compared by number. */
    public const EDUCATION = [1 => '10वीं या कम / Up to class 10', 2 => '12वीं / Class 12', 3 => 'डिप्लोमा / Diploma', 4 => 'स्नातक / Graduate', 5 => 'स्नातकोत्तर / Postgraduate', 6 => 'डॉक्टरेट / Doctorate'];

    public const WORK = [
        'government' => 'सरकारी नौकरी / Government job', 'private' => 'निजी नौकरी / Private job', 'business' => 'व्यापार / Business',
        'professional' => 'स्वतंत्र पेशा / Self-employed professional', 'studying' => 'पढ़ाई कर रहे हैं / Studying', 'home' => 'अभी काम नहीं / Not working',
    ];

    public const DIET = ['veg' => 'शाकाहारी / Vegetarian', 'egg' => 'अंडा खाते हैं / Eats eggs', 'nonveg' => 'मांसाहारी / Non-vegetarian'];

    public const HABITS = ['no' => 'नहीं / No', 'sometimes' => 'कभी-कभी / Sometimes', 'yes' => 'हाँ / Yes'];

    public const RASHI = [
        'mesh' => 'मेष / Mesh (Aries)', 'vrishabh' => 'वृषभ / Vrishabh (Taurus)', 'mithun' => 'मिथुन / Mithun (Gemini)', 'kark' => 'कर्क / Kark (Cancer)',
        'simha' => 'सिंह / Simha (Leo)', 'kanya' => 'कन्या / Kanya (Virgo)', 'tula' => 'तुला / Tula (Libra)', 'vrishchik' => 'वृश्चिक / Vrishchik (Scorpio)',
        'dhanu' => 'धनु / Dhanu (Sagittarius)', 'makar' => 'मकर / Makar (Capricorn)', 'kumbh' => 'कुंभ / Kumbh (Aquarius)', 'meen' => 'मीन / Meen (Pisces)',
    ];

    public const NAKSHATRA = [
        'ashwini' => 'अश्विनी / Ashwini', 'bharani' => 'भरणी / Bharani', 'krittika' => 'कृत्तिका / Krittika', 'rohini' => 'रोहिणी / Rohini',
        'mrigashira' => 'मृगशिरा / Mrigashira', 'ardra' => 'आर्द्रा / Ardra', 'punarvasu' => 'पुनर्वसु / Punarvasu', 'pushya' => 'पुष्य / Pushya',
        'ashlesha' => 'आश्लेषा / Ashlesha', 'magha' => 'मघा / Magha', 'purva_phalguni' => 'पूर्वा फाल्गुनी / Purva Phalguni', 'uttara_phalguni' => 'उत्तरा फाल्गुनी / Uttara Phalguni',
        'hasta' => 'हस्त / Hasta', 'chitra' => 'चित्रा / Chitra', 'swati' => 'स्वाति / Swati', 'vishakha' => 'विशाखा / Vishakha',
        'anuradha' => 'अनुराधा / Anuradha', 'jyeshtha' => 'ज्येष्ठा / Jyeshtha', 'mula' => 'मूल / Mula', 'purva_ashadha' => 'पूर्वाषाढ़ा / Purva Ashadha',
        'uttara_ashadha' => 'उत्तराषाढ़ा / Uttara Ashadha', 'shravana' => 'श्रवण / Shravana', 'dhanishta' => 'धनिष्ठा / Dhanishta', 'shatabhisha' => 'शतभिषा / Shatabhisha',
        'purva_bhadrapada' => 'पूर्वा भाद्रपद / Purva Bhadrapada', 'uttara_bhadrapada' => 'उत्तरा भाद्रपद / Uttara Bhadrapada', 'revati' => 'रेवती / Revati',
    ];

    /** Photos besides the main one. */
    public const MORE_PHOTOS = 4;

    /** Choices from a list, which need no reading by the committee. */
    public const PREFERENCES = ['pref_age_min', 'pref_age_max', 'pref_height_min', 'pref_height_max', 'pref_education', 'pref_marital', 'pref_manglik', 'pref_diet'];

    public const STATUSES = [
        'pending' => 'समिति की स्वीकृति बाकी / Waiting for approval', 'approved' => 'दिख रही है / Visible',
        'declined' => 'स्वीकृत नहीं / Not approved', 'paused' => 'छिपी हुई / Hidden', 'settled' => 'रिश्ता तय / Match found',
    ];

    protected $fillable = [
        'relation', 'first_name', 'last_name', 'gender', 'dob', 'birth_time', 'birth_place', 'height', 'marital_status', 'gotra', 'manglik',
        'education', 'occupation', 'income', 'city', 'about', 'family', 'expectations', 'hide_photo',
        'education_level', 'work_type', 'diet', 'habits', 'rashi', 'nakshatra', 'native_place', 'father_occupation', 'mother_occupation', 'siblings',
        'more_photos', 'pref_city', ...self::PREFERENCES,
    ];

    protected $attributes = ['status' => 'pending', 'hide_photo' => true];

    protected $casts = ['hide_photo' => 'boolean', 'reviewed_at' => 'datetime', 'more_photos' => 'array'];

    protected static function booted(): void
    {
        static::deleted(fn (MatchProfile $profile) => Storage::disk('local')->delete(array_values($profile->photos())));
    }

    public function member()
    {
        return $this->belongsTo(Member::class);
    }

    /** Approved profiles of other paid members, without anyone blocked in either direction. */
    public function scopeVisibleTo($query, Member $viewer)
    {
        return $query->where('status', 'approved')->where('member_id', '!=', $viewer->id)
            ->whereIn('member_id', Member::paid()->where('is_active', true)->select('id'))
            ->whereNotIn('member_id', MemberLink::where('type', 'block')->where('member_id', $viewer->id)->select('other_id'))
            ->whereNotIn('member_id', MemberLink::where('type', 'block')->where('other_id', $viewer->id)->select('member_id'));
    }

    public function marks()
    {
        return $this->hasMany(MatchMark::class, 'profile_id');
    }

    public function reports()
    {
        return $this->hasMany(MatchReport::class, 'profile_id');
    }

    public function interests()
    {
        return MatchInterest::where(fn ($query) => $query->where('from_id', $this->id)->orWhere('to_id', $this->id));
    }

    /** An accepted interest between this profile and any profile of the viewer. */
    public function connectedTo(Member $viewer): bool
    {
        $own = self::where('member_id', $viewer->id)->select('id');

        return MatchInterest::where('status', 'accepted')->where(fn ($query) => $query
            ->where(fn ($q) => $q->where('from_id', $this->id)->whereIn('to_id', $own))
            ->orWhere(fn ($q) => $q->where('to_id', $this->id)->whereIn('from_id', $own)))->exists();
    }

    public function getFullNameAttribute(): string
    {
        return trim("{$this->first_name} {$this->last_name}");
    }

    public function getAgeAttribute(): int
    {
        return (int) Carbon::parse($this->dob)->diffInYears(Carbon::parse(Site::now()->toDateString()));
    }

    public function heightLabel(): ?string
    {
        return $this->height ? self::heights()[$this->height] ?? "{$this->height} cm" : null;
    }

    /** @return array<int, string> centimetres to feet and inches */
    public static function heights(): array
    {
        $heights = [];
        for ($inches = 53; $inches <= 84; $inches++) {
            $cm = (int) round($inches * 2.54);
            $heights[$cm] = intdiv($inches, 12)."' ".($inches % 12)."\" ($cm cm)";
        }

        return $heights;
    }

    /** What every paid member may read, in groups. */
    public function sections(): array
    {
        $label = fn (array $list, $key) => Site::label($list[$key] ?? null);

        return array_filter(array_map('array_filter', [
            __('परिचय') => [
                __('आयु') => __(':age वर्ष', ['age' => $this->age]),
                __('कद') => $this->heightLabel(),
                __('वैवाहिक स्थिति') => $label(self::MARITAL, $this->marital_status),
                __('शहर') => $this->city,
                __('मूल निवास') => $this->native_place,
                __('खान-पान') => $label(self::DIET, $this->diet),
                __('धूम्रपान या शराब') => $label(self::HABITS, $this->habits),
            ],
            __('शिक्षा और काम') => [
                __('शिक्षा') => $this->education,
                __('शिक्षा का स्तर') => $label(self::EDUCATION, $this->education_level),
                __('व्यवसाय') => $this->occupation,
                __('काम का प्रकार') => $label(self::WORK, $this->work_type),
                __('वार्षिक आय') => $this->income,
            ],
            __('गोत्र और कुंडली') => [
                __('गोत्र') => Site::label(Member::GOTRAS[$this->gotra] ?? $this->gotra),
                __('जन्म राशि') => $label(self::RASHI, $this->rashi),
                __('नक्षत्र') => $label(self::NAKSHATRA, $this->nakshatra),
                __('मांगलिक') => $label(self::MANGLIK, $this->manglik),
            ],
            __('परिवार') => [
                __('पिता का व्यवसाय') => $this->father_occupation,
                __('माता का व्यवसाय') => $this->mother_occupation,
                __('भाई-बहन') => $this->siblings,
            ],
        ]));
    }

    public function openDetails(): array
    {
        return array_merge(...array_values($this->sections()));
    }

    /** The partner they look for, in words. */
    public function preferences(): array
    {
        $range = fn ($min, $max) => $min && $max ? "$min – $max" : ($min ? __(':value या अधिक', ['value' => $min]) : ($max ? __(':value तक', ['value' => $max]) : null));
        $heights = self::heights();

        return array_filter([
            __('आयु') => $range($this->pref_age_min, $this->pref_age_max),
            __('कद') => $range($heights[$this->pref_height_min] ?? null, $heights[$this->pref_height_max] ?? null),
            __('कम से कम शिक्षा') => Site::label(self::EDUCATION[$this->pref_education] ?? null),
            __('वैवाहिक स्थिति') => Site::label(self::MARITAL[$this->pref_marital] ?? null),
            __('मांगलिक') => Site::label(self::MANGLIK[$this->pref_manglik] ?? null),
            __('खान-पान') => Site::label(self::DIET[$this->pref_diet] ?? null),
            __('शहर') => $this->pref_city,
        ]);
    }

    /**
     * How another candidate meets these preferences. Null: that family has not filled it in.
     *
     * @return array<string, ?bool>
     */
    public function compare(self $other): array
    {
        $between = fn ($value, $min, $max) => $value ? (! $min || $value >= $min) && (! $max || $value <= $max) : null;
        $checks = [];

        if ($this->pref_age_min || $this->pref_age_max) {
            $checks[__('आयु')] = $between($other->age, $this->pref_age_min, $this->pref_age_max);
        }
        if ($this->pref_height_min || $this->pref_height_max) {
            $checks[__('कद')] = $between($other->height, $this->pref_height_min, $this->pref_height_max);
        }
        if ($this->pref_education) {
            $checks[__('शिक्षा')] = $between($other->education_level, $this->pref_education, null);
        }
        if ($this->pref_marital) {
            $checks[__('वैवाहिक स्थिति')] = $other->marital_status === $this->pref_marital;
        }
        if ($this->pref_manglik) {
            $checks[__('मांगलिक')] = $other->manglik ? ($this->pref_manglik === 'no') === ($other->manglik === 'no') : null;
        }
        if ($this->pref_diet) {
            $checks[__('खान-पान')] = $other->diet ? $other->diet === $this->pref_diet : null;
        }
        if ($this->pref_city) {
            $checks[__('शहर')] = collect(preg_split('/\s*[,\/]\s*/u', $this->pref_city))->filter()->contains(fn ($city) => mb_stripos($other->city, $city) !== false);
        }

        return $checks;
    }

    /** Share of both families' preferences that fit, in percent. Null when neither has any that can be checked. */
    public function matchPercent(self $other): ?int
    {
        $checks = array_filter([...array_values($this->compare($other)), ...array_values($other->compare($this))], fn ($fits) => $fits !== null);

        if (! $checks) {
            return null;
        }
        $checks[] = $this->gotra !== $other->gotra;

        return (int) round(100 * count(array_filter($checks)) / count($checks));
    }

    /**
     * Birth star and moon sign as numbers, when the family has given enough. Most stars lie in one sign, which then need
     * not be given.
     *
     * @return ?array{star: int, sign: int, second: bool}
     */
    public function star(): ?array
    {
        $star = array_search($this->nakshatra, array_keys(self::NAKSHATRA), true);
        if ($star === false) {
            return null;
        }
        $signs = Gunas::signsOf($star);
        $sign = $this->rashi ? array_search($this->rashi, array_keys(self::RASHI), true) : (count($signs) === 1 ? $signs[0] : false);
        if (! in_array($sign, $signs, true)) {
            return null;
        }

        // Two stars cross the middle of Dhanu and Makar. Without a birth time, the half that holds most of the star counts.
        $second = ! ($star === 18 || ($star === 20 && $sign === 9));
        if (in_array($star, [19, 21], true) && $this->birth_time) {
            $born = Gunas::atBirth($this->dob, $this->birth_time);
            $second = [$born['star'], $born['sign']] === [$star, $sign] ? $born['second'] : $second;
        }

        return compact('star', 'sign', 'second');
    }

    /** The 36 guna points with a candidate of the other side, or null when a star or sign is missing. */
    public function gunas(self $other): ?array
    {
        [$groom, $bride] = $this->gender === 'male' ? [$this, $other] : [$other, $this];
        if ($groom->gender === $bride->gender || ! ($a = $groom->star()) || ! ($b = $bride->star())) {
            return null;
        }

        return Gunas::match($a, $b);
    }

    /** @return array<string, string> every photo by a short key that changes with the file */
    public function photos(): array
    {
        $paths = array_filter([$this->photo, ...($this->more_photos ?? [])]);

        return array_combine(array_map(fn ($path) => 'p'.substr(md5($path), 0, 8), $paths), $paths);
    }

    /** What could still be added; more complete profiles get better suggestions. */
    public function missing(): array
    {
        return array_keys(array_filter([
            __('फ़ोटो') => ! $this->photo,
            __('कद') => ! $this->height,
            __('शिक्षा का स्तर') => ! $this->education_level,
            __('वार्षिक आय') => ! $this->income,
            __('खान-पान') => ! $this->diet,
            __('मांगलिक') => ! $this->manglik,
            __('राशि और नक्षत्र') => ! $this->star(),
            __('उम्मीदवार के बारे में') => ! $this->about,
            __('परिवार के बारे में') => ! $this->family,
            __('जीवनसाथी की पसंद') => ! $this->preferences(),
        ]));
    }

    public function completeness(): int
    {
        return 100 - 10 * count($this->missing());
    }

    /**
     * Only for families whose interest was accepted, the owner and the committee. A birth date that is also the member's own
     * stays out, because with the mobile number it is the login after a password reset.
     */
    public function privateDetails(bool $full = false): array
    {
        $ownDate = substr((string) $this->dob, 0, 10) === substr((string) $this->member->dob, 0, 10);

        return array_filter([
            __('पूरा नाम') => $this->full_name,
            __('जन्मतिथि') => $ownDate && ! $full ? __('परिवार से पूछें') : Site::date($this->dob),
            __('जन्म समय') => Site::time($this->birth_time),
            __('जन्म स्थान') => $this->birth_place,
            __('परिवार का संपर्क') => $this->member->full_name.' ('.Site::label(self::RELATIONS[$this->relation] ?? null).')',
            __('मोबाइल') => $this->member->mobile,
        ]);
    }

    protected function announceDecision(): void
    {
        MemberAlert::profileDecided($this);
    }
}
