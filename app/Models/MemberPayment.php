<?php

namespace App\Models;

use App\Support\Cashfree;
use App\Support\Site;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/** One membership fee, paid online through Cashfree or recorded by an admin. */
class MemberPayment extends Model
{
    public const PLANS = ['annual' => 'वार्षिक / Annual', 'lifetime' => 'आजीवन / Lifetime'];

    public const METHODS = ['cashfree' => 'Online', 'cash' => 'Cash', 'upi' => 'UPI / QR', 'bank' => 'Bank transfer'];

    protected $fillable = ['member_id', 'payer', 'order_id', 'plan', 'amount', 'method', 'status', 'reference', 'session_id', 'paid_at'];

    protected $hidden = ['session_id'];

    protected $attributes = ['status' => 'pending', 'method' => 'cashfree'];

    protected $casts = ['paid_at' => 'datetime', 'amount' => 'decimal:2'];

    protected static function booted(): void
    {
        static::creating(function (MemberPayment $payment) {
            $payment->order_id ??= 'KKBJ-'.$payment->member_id.'-'.Str::upper(Str::random(12));
            $payment->payer ??= "{$payment->member->full_name} ({$payment->member->member_no})";
        });
    }

    public function member()
    {
        return $this->belongsTo(Member::class);
    }

    /** A fee an admin received in cash, by QR code or by bank transfer. The member is paid at once. */
    public static function recordOffline(Member $member, array $data): self
    {
        return DB::transaction(function () use ($member, $data) {
            $payment = $member->payments()->create([
                ...Arr::only($data, ['plan', 'amount', 'method', 'reference']),
                'status' => 'paid',
                // Noon in India, so the day stays the same in every time zone.
                'paid_at' => Carbon::parse(substr($data['paid_at'], 0, 10).' 12:00', config('samaj.timezone'))->utc(),
            ]);
            $member->refreshMembership();
            if (! $member->is_active && ($data['approve'] ?? false)) {
                $member->update(['is_active' => true]);
            }

            return $payment;
        });
    }

    public function isPaid(): bool
    {
        return $this->status === 'paid';
    }

    /** The day it was paid, in India. */
    public function paidOn(): string
    {
        return Site::date($this->paid_at->copy()->setTimezone(config('samaj.timezone')));
    }

    /** Asks Cashfree what happened to this order. Cashfree's own answer is the only thing that marks it as paid. */
    public function sync(): void
    {
        if ($this->method !== 'cashfree' || in_array($this->status, ['paid', 'refunded'], true)) {
            return;
        }

        $order = Cashfree::order($this->order_id);

        if (($order['order_status'] ?? null) === 'PAID') {
            if (($order['order_id'] ?? null) !== $this->order_id || ($order['order_currency'] ?? null) !== 'INR' || abs((float) ($order['order_amount'] ?? 0) - (float) $this->amount) > 0.001) {
                Log::error('Cashfree order does not match our record', ['order_id' => $this->order_id]);

                return;
            }
            $this->markPaid((string) ($order['cf_order_id'] ?? ''));
        } elseif (in_array($order['order_status'] ?? null, ['EXPIRED', 'TERMINATED'], true)) {
            $this->update(['status' => 'expired']);
        }
    }

    /** The webhook and the returning browser often arrive together, so the row is locked and counted once. */
    private function markPaid(string $reference): void
    {
        DB::transaction(function () use ($reference) {
            $row = self::lockForUpdate()->find($this->id);

            if (! in_array($row->status, ['paid', 'refunded'], true)) {
                $row->update(['status' => 'paid', 'reference' => $reference, 'paid_at' => now()]);
                $row->member?->refreshMembership();
            }
        });
        $this->refresh();
    }
}
