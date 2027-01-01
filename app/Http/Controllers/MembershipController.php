<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Models\MemberPayment;
use App\Support\Cashfree;
use App\Support\MemberPdf;
use App\Support\Site;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

/** Membership fees. Only approved members can pay, so that nobody needs a refund when an application is declined. */
class MembershipController extends Controller
{
    public function index()
    {
        $this->syncOpenOrders();
        $member = $this->member()->refresh();

        return view('account-membership', [
            'member' => $member,
            'fees' => collect(MemberPayment::PLANS)->map(fn ($label, $plan) => Site::fee($plan)),
            'payments' => $member->payments()->whereIn('status', ['paid', 'refunded'])->latest('paid_at')->get(),
            'online' => Cashfree::configured(),
        ]);
    }

    public function start(Request $request)
    {
        $plan = $request->validate(['plan' => ['required', Rule::in(array_keys(MemberPayment::PLANS))]])['plan'];
        $failed = redirect('/account/membership')->with('error', __('भुगतान अभी शुरू नहीं हो सका। कृपया थोड़ी देर बाद फिर कोशिश करें।'));

        if (! Cashfree::configured()) {
            return $failed;
        }

        // An earlier order may have been paid in a tab that was closed: count it before charging again.
        $this->syncOpenOrders();

        if (! $this->member()->refresh()->canPay($plan)) {
            return redirect('/account/membership');
        }

        $payment = $this->member()->payments()->create(['plan' => $plan, 'amount' => Site::fee($plan)]);

        try {
            $payment->update(['session_id' => Cashfree::createOrder($payment)]);
        } catch (\Throwable $e) {
            report($e);
            $payment->update(['status' => 'failed']);

            return $failed;
        }

        return redirect("/account/membership/pay/{$payment->order_id}");
    }

    public function pay(string $order)
    {
        $payment = $this->own($order);

        return $payment->status === 'pending' && $payment->session_id
            ? view('account-pay', ['payment' => $payment, 'mode' => Cashfree::mode()])
            : redirect('/account/membership');
    }

    /** Cashfree sends the browser back here. The address proves nothing, so the order is looked up. */
    public function returned(Request $request)
    {
        $payment = $this->own((string) $request->query('order_id'));
        rescue(fn () => $payment->sync());

        return redirect('/account/membership')->with($payment->isPaid()
            ? ['success' => __('भुगतान मिल गया है। आपकी सदस्यता सक्रिय है।')]
            : ['error' => __('भुगतान अभी पूरा नहीं हुआ है। अगर पैसे कट गए हैं, तो कुछ मिनट बाद यह पेज फिर खोलें; दोबारा भुगतान न करें।')]);
    }

    public function receipt(string $order)
    {
        $payment = $this->own($order);
        abort_unless($payment->isPaid(), 404);

        return MemberPdf::receipt($payment);
    }

    public function webhook(Request $request)
    {
        abort_unless(Cashfree::validSignature($request->getContent(), $request->header('x-webhook-timestamp'), $request->header('x-webhook-signature')), 401);

        // A failure here answers with an error, and Cashfree then sends the message again.
        $order = $request->json('data.order.order_id');
        MemberPayment::where('order_id', is_string($order) ? $order : '')->first()?->sync();

        return response()->noContent(200);
    }

    private function syncOpenOrders(): void
    {
        if (Cashfree::configured()) {
            $this->member()->payments()->where('status', 'pending')->where('method', 'cashfree')->where('created_at', '>', now()->subDays(3))->latest('id')->limit(3)->get()
                ->each(fn (MemberPayment $payment) => rescue(fn () => $payment->sync()));
        }
    }

    private function own(string $order): MemberPayment
    {
        return $this->member()->payments()->where('order_id', $order)->firstOrFail();
    }

    private function member(): Member
    {
        return Auth::guard('member')->user();
    }
}
