<?php

namespace App\Models;

use App\Support\MemberAlert;
use App\Support\Site;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/** Changes a member asked for. Nothing reaches the member's record until an admin approves. */
class MemberUpdate extends Model
{
    public const LABELS = [
        'avatar' => 'प्रोफाइल फोटो / Profile Photo',
        'first_name' => 'प्रथम नाम / First Name',
        'last_name' => 'उपनाम / Last Name',
        'dob' => 'जन्मतिथि / Date of Birth',
        'father_name' => 'पिता का नाम / Father\'s Name',
        'mobile' => 'मोबाइल नंबर / Mobile',
        'occupation' => 'व्यवसाय / Occupation',
        'gotra' => 'गोत्र / Gotra',
        'aspad' => 'अस्पद / Aspad',
        'blood_group' => 'ब्लड ग्रुप / Blood Group',
        'resident_phone' => 'फोन नंबर (निवास) / Resident Phone',
        'residential_address' => 'निवास पता / Residential Address',
        'office_address' => 'कार्यालय पता / Office Address',
        'office_phone' => 'फोन नंबर (कार्यालय) / Office Phone',
        'other_members' => 'परिवार के सदस्य / Family members',
    ];

    public const PHOTO_FOLDER = 'uploads/profile_images/';

    protected $guarded = [];

    protected $attributes = ['status' => 'pending'];

    protected $casts = ['new_values' => 'array', 'old_values' => 'array', 'reviewed_at' => 'datetime'];

    public function member()
    {
        return $this->belongsTo(Member::class);
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    /** Saves a request with the fields that differ from the member's record. Null when nothing differs. */
    public static function request(Member $member, array $data): ?self
    {
        return DB::transaction(function () use ($member, $data) {
            $member = Member::lockForUpdate()->findOrFail($member->id);

            if ($member->updates()->pending()->exists()) {
                throw ValidationException::withMessages(['data.first_name' => __('आपका एक अनुरोध पहले से समिति के पास है।')]);
            }

            $new_values = $old_values = [];
            foreach (array_keys(self::LABELS) as $field) {
                $old = self::tidy($field, $member->$field);
                $new = self::tidy($field, $data[$field] ?? null);
                if ($old !== $new) {
                    $new_values[$field] = $new;
                    $old_values[$field] = $old;
                }
            }

            return $new_values ? $member->updates()->create(compact('new_values', 'old_values')) : null;
        });
    }

    /** One form for values that mean the same, so that only real changes are noticed. */
    private static function tidy(string $field, mixed $value): mixed
    {
        if ($field === 'other_members') {
            return array_values(array_map(function (array $person) {
                $person = array_filter($person, fn ($v) => $v !== null && $v !== '');
                if (isset($person['dob'])) {
                    $person['dob'] = substr($person['dob'], 0, 10);
                }
                ksort($person);

                return $person;
            }, $value ?? []));
        }

        return match (true) {
            $value === null, $value === '' => null,
            $field === 'dob' => substr((string) $value, 0, 10),
            default => (string) $value,
        };
    }

    /** Applies the changes. Throws when another member took the number or name in the meantime. */
    public function approve(): void
    {
        $oldPhoto = DB::transaction(function () {
            $update = $this->lockPending();
            $member = Member::lockForUpdate()->findOrFail($update->member_id);
            $oldPhoto = $member->avatar;
            $member->fill($update->new_values);

            $others = fn () => Member::whereKeyNot($member->id);
            if ($others()->where('mobile', $member->mobile)->exists()) {
                throw ValidationException::withMessages(['update' => 'Another member already uses this mobile number.']);
            }
            if ($others()->where('first_name', $member->first_name)->where('last_name', $member->last_name)->whereDate('dob', $member->dob)->exists()) {
                throw ValidationException::withMessages(['update' => 'Another member has the same name and date of birth.']);
            }

            $member->save();
            $update->close('approved');

            return array_key_exists('avatar', $update->new_values) ? $oldPhoto : null;
        });

        self::deletePhoto($oldPhoto);
        $this->refresh();
        MemberAlert::updateDecided($this);
    }

    public function decline(string $note): void
    {
        DB::transaction(fn () => $this->lockPending()->close('declined', $note));
        self::deletePhoto($this->new_values['avatar'] ?? null);
        $this->refresh();
        MemberAlert::updateDecided($this);
    }

    public function withdraw(): void
    {
        DB::transaction(fn () => $this->lockPending()->delete());
        self::deletePhoto($this->new_values['avatar'] ?? null);
    }

    private function lockPending(): self
    {
        return self::pending()->lockForUpdate()->find($this->id)
            ?? throw ValidationException::withMessages(['update' => 'This request was already decided or withdrawn.']);
    }

    private function close(string $status, ?string $note = null): void
    {
        $this->update(['status' => $status, 'note' => $note, 'reviewed_by' => Auth::guard('web')->id(), 'reviewed_at' => now()]);
    }

    /** Removes an uploaded profile photo that no member uses any more. */
    private static function deletePhoto(?string $path): void
    {
        if ($path && str_starts_with($path, self::PHOTO_FOLDER) && ! str_contains($path, '..') && Member::where('avatar', $path)->doesntExist()) {
            Storage::disk('public')->delete($path);
        }
    }

    /** @return array<int, string> */
    public function changedLabels(): array
    {
        return array_map(fn (string $field) => Site::label(self::LABELS[$field] ?? $field), array_keys($this->new_values));
    }

    /** A stored value as readable lines. */
    public static function lines(string $field, mixed $value): array
    {
        if ($value === null || $value === '' || $value === []) {
            return [];
        }

        return match ($field) {
            'other_members' => array_map(fn (array $person) => collect([$person['full_name'] ?? '', ...array_values(Member::familyDetails($person))])->implode(', '), $value),
            'gotra' => [Site::label(Member::GOTRAS[$value] ?? $value)],
            'dob' => [Site::date($value)],
            default => [$value],
        };
    }
}
