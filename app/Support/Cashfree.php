<?php

namespace App\Support;

use App\Models\MemberPayment;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

/** The few Cashfree Payment Gateway calls this site needs. Docs: cashfree.com/docs/api-reference/payments (version 2025-01-01). */
class Cashfree
{
    public static function configured(): bool
    {
        return filled(config('services.cashfree.app_id')) && filled(config('services.cashfree.secret'));
    }

    public static function mode(): string
    {
        return config('services.cashfree.mode') === 'production' ? 'production' : 'sandbox';
    }

    /** Opens an order and returns the session id for the checkout page. */
    public static function createOrder(MemberPayment $payment): string
    {
        $meta = ['return_url' => url('account/membership/return').'?order_id='.$payment->order_id];

        // Cashfree can only reach a public https address. Elsewhere the returning browser updates the payment.
        if (str_starts_with(url('/'), 'https://')) {
            $meta['notify_url'] = url('payments/cashfree/webhook');
        }

        return self::api()->post('/orders', [
            'order_id' => $payment->order_id,
            'order_amount' => (float) $payment->amount,
            'order_currency' => 'INR',
            'customer_details' => ['customer_id' => $payment->member->member_no, 'customer_phone' => $payment->member->mobile],
            'order_meta' => $meta,
            'order_expiry_time' => now()->addHour()->toIso8601String(),
            'order_note' => "Membership fee - {$payment->plan}",
        ])->throw()->json('payment_session_id') ?? throw new \RuntimeException('Cashfree sent no payment session.');
    }

    public static function order(string $orderId): array
    {
        return self::api()->get('/orders/'.rawurlencode($orderId))->throw()->json() ?? [];
    }

    public static function validSignature(string $body, ?string $timestamp, ?string $signature): bool
    {
        return self::configured() && $timestamp && $signature
            && hash_equals(base64_encode(hash_hmac('sha256', $timestamp.$body, config('services.cashfree.secret'), true)), $signature);
    }

    private static function api(): PendingRequest
    {
        return Http::baseUrl(self::mode() === 'production' ? 'https://api.cashfree.com/pg' : 'https://sandbox.cashfree.com/pg')
            ->withHeaders([
                'x-client-id' => config('services.cashfree.app_id'),
                'x-client-secret' => config('services.cashfree.secret'),
                'x-api-version' => '2025-01-01',
            ])
            ->acceptJson()->asJson()->connectTimeout(5)->timeout(15);
    }
}
