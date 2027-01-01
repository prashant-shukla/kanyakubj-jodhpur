<?php

namespace App\Models;

use App\Support\MemberAlert;
use App\Support\Site;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/** A marriage profile that a paid member keeps for themselves or a relative. Seen only by other paid members, after approval. */
class MatchProfile extends Model
{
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

    public const STATUSES = [
        'pending' => 'समिति की स्वीकृति बाकी / Waiting for approval', 'approved' => 'दिख रही है / Visible',
        'declined' => 'स्वीकृत नहीं / Not approved', 'paused' => 'छिपी हुई / Hidden',
    ];

    protected $fillable = [
        'relation', 'first_name', 'last_name', 'gender', 'dob', 'birth_time', 'birth_place', 'height', 'marital_status', 'gotra', 'manglik',
        'education', 'occupation', 'income', 'city', 'about', 'family', 'expectations', 'hide_photo',
    ];

    protected $attributes = ['status' => 'pending', 'hide_photo' => true];

    protected $casts = ['hide_photo' => 'boolean', 'reviewed_at' => 'datetime'];

    protected static function booted(): void
    {
        static::deleted(fn (MatchProfile $profile) => $profile->photo && Storage::disk('local')->delete($profile->photo));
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

    /** What every paid member may read. */
    public function openDetails(): array
    {
        return array_filter([
            __('आयु') => __(':age वर्ष', ['age' => $this->age]),
            __('कद') => $this->heightLabel(),
            __('वैवाहिक स्थिति') => Site::label(self::MARITAL[$this->marital_status] ?? null),
            __('गोत्र') => Site::label(Member::GOTRAS[$this->gotra] ?? $this->gotra),
            __('मांगलिक') => Site::label(self::MANGLIK[$this->manglik] ?? null),
            __('शिक्षा') => $this->education,
            __('व्यवसाय') => $this->occupation,
            __('वार्षिक आय') => $this->income,
            __('शहर') => $this->city,
        ]);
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

    /** Changes with the content, so that an admin never approves something other than what they read. */
    public function version(): string
    {
        return md5(json_encode([$this->only([...$this->fillable, 'photo', 'status'])]));
    }

    public function decide(string $status, string $seen, ?string $note = null): void
    {
        $this->getConnection()->transaction(function () use ($status, $seen, $note) {
            $row = self::lockForUpdate()->find($this->id);
            if (! $row || $row->version() !== $seen) {
                throw ValidationException::withMessages(['status' => 'The family changed this profile while you were reading. Open it again.']);
            }
            $row->forceFill(['status' => $status, 'note' => $note, 'reviewed_by' => auth()->id(), 'reviewed_at' => now()])->save();
        });
        $this->refresh();
        MemberAlert::profileDecided($this);
    }
}
