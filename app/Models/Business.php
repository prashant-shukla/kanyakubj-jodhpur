<?php

namespace App\Models;

use App\Models\Concerns\NeedsApproval;
use App\Support\MemberAlert;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/** A business or profession that a paid member lists. Everyone can read it once the committee approved it. */
class Business extends Model
{
    use NeedsApproval;

    public const LIMIT = 3;

    public const CATEGORIES = [
        'shop' => 'दुकान और व्यापार / Shops and trade',
        'food' => 'भोजन और कैटरिंग / Food and catering',
        'health' => 'स्वास्थ्य / Health',
        'education' => 'शिक्षा और कोचिंग / Education and coaching',
        'legal' => 'कानून, कर और लेखा / Law, tax and accounts',
        'religious' => 'पूजा, कर्मकांड और ज्योतिष / Puja, rituals and astrology',
        'property' => 'निर्माण और संपत्ति / Building and property',
        'technology' => 'कंप्यूटर और तकनीक / Computers and technology',
        'finance' => 'बीमा और वित्त / Insurance and finance',
        'travel' => 'यात्रा और परिवहन / Travel and transport',
        'events' => 'विवाह और आयोजन सेवा / Wedding and event services',
        'repair' => 'मरम्मत और घरेलू सेवा / Repairs and home services',
        'industry' => 'उद्योग और हस्तशिल्प / Industry and handicrafts',
        'other' => 'अन्य / Other',
    ];

    public const STATUSES = MatchProfile::STATUSES;

    protected $fillable = ['name', 'category', 'about', 'city', 'address', 'hours', 'phone', 'whatsapp', 'email', 'website'];

    protected $attributes = ['status' => 'pending'];

    protected $casts = ['reviewed_at' => 'datetime'];

    protected static function booted(): void
    {
        static::deleted(fn (Business $business) => $business->photo && Storage::disk('local')->delete($business->photo));
    }

    public function member()
    {
        return $this->belongsTo(Member::class);
    }

    /** Listings disappear when the membership ends and come back when it is renewed. */
    public function scopeListed($query)
    {
        return $query->where('status', 'approved')->whereIn('member_id', Member::paid()->where('is_active', true)->select('id'));
    }

    public function photoUrl(): ?string
    {
        return $this->photo ? url("business-photo/{$this->id}").'?v='.substr(md5($this->photo), 0, 8) : null;
    }

    /** For tel: links. Ten digits are an Indian mobile number; others are dialled as written. */
    public function dialNumber(): string
    {
        $digits = preg_replace('/[^\d+]/', '', $this->phone);

        return preg_match('/^[6-9]\d{9}$/', $digits) ? "+91$digits" : $digits;
    }

    protected function announceDecision(): void
    {
        MemberAlert::businessDecided($this);
    }
}
