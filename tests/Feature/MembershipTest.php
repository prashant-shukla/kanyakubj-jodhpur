<?php

namespace Tests\Feature;

use App\Filament\Resources\MemberPaymentResource\Pages\ManageMemberPayments;
use App\Filament\Resources\MemberResource\Pages\ListMembers;
use App\Models\Member;
use App\Models\MemberPayment;
use App\Models\User;
use App\Support\Site;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class MembershipTest extends TestCase
{
    use RefreshDatabase;

    private Member $member;

    /** What the pretend Cashfree answers about an order. */
    private array $order = ['order_status' => 'ACTIVE'];

    private int $createStatus = 200;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2027-01-10 06:00:00');
        config(['services.cashfree' => ['app_id' => 'test-app', 'secret' => 'test-secret', 'mode' => 'sandbox']]);
        Http::preventStrayRequests();
        Http::fake(['sandbox.cashfree.com/pg/*' => function (Request $request) {
            if ($request->method() === 'POST') {
                return Http::response(['payment_session_id' => 'session_abc'], $this->createStatus);
            }

            return Http::response($this->order + ['order_id' => basename($request->url()), 'order_amount' => 501, 'order_currency' => 'INR', 'cf_order_id' => '77']);
        }]);
        $this->member = Member::create(['first_name' => 'Ravi', 'last_name' => 'Test', 'dob' => '1980-03-05', 'mobile' => '9111111111', 'gotra' => 'garg', 'password' => 'new secret 1', 'is_active' => true])->refresh();
        $this->login();
    }

    public function test_paying_the_annual_fee(): void
    {
        $this->get('/account/membership?lang=en')->assertOk()->assertSee('₹501')->assertSee('₹5,100');
        // The price always comes from the server.
        $this->post('/account/membership', ['plan' => 'annual', 'amount' => 1]);
        $payment = MemberPayment::sole();
        $this->assertSame('501.00', $payment->amount);
        Http::assertSent(fn (Request $request) => $request->method() === 'POST' && $request['order_amount'] == 501 && $request['order_id'] === $payment->order_id
            && $request['customer_details']['customer_phone'] === '9111111111' && $request->hasHeader('x-client-secret', 'test-secret') && $request->hasHeader('x-api-version', '2025-01-01'));
        $this->get("/account/membership/pay/{$payment->order_id}")->assertOk()->assertSee('session_abc')->assertSee('data-mode="sandbox"', false)->assertDontSee('test-secret');

        // Coming back proves nothing while Cashfree says it is unpaid.
        $this->get("/account/membership/return?order_id={$payment->order_id}")->assertSessionHas('error');
        $this->assertFalse($this->member->fresh()->hasPaidMembership());

        $this->order = ['order_status' => 'PAID'];
        $this->get("/account/membership/return?order_id={$payment->order_id}")->assertSessionHas('success');
        $this->assertSame(['annual', '2028-01-09'], [$this->member->fresh()->membership_plan, substr($this->member->fresh()->membership_until, 0, 10)]);

        // A late webhook for the same order adds nothing.
        $this->webhook($payment->order_id)->assertOk();
        $this->assertSame('2028-01-09', substr($this->member->fresh()->membership_until, 0, 10));

        $this->assertStringStartsWith('%PDF-', $this->get("/account/membership/receipt/{$payment->order_id}")->assertOk()->getContent());
        $this->post('/account/membership', ['plan' => 'annual']);
        $this->assertSame(1, MemberPayment::count(), 'The annual fee cannot be paid twice by mistake.');
    }

    public function test_the_webhook_needs_a_valid_signature_and_asks_cashfree(): void
    {
        $payment = $this->member->payments()->create(['plan' => 'annual', 'amount' => 501]);
        $this->webhook($payment->order_id, 'wrong-secret')->assertUnauthorized();

        // Signed, but Cashfree itself says the order is still open.
        $this->webhook($payment->order_id)->assertOk();
        $this->assertSame('pending', $payment->fresh()->status);

        $this->order = ['order_status' => 'PAID', 'order_amount' => 1];
        $this->webhook($payment->order_id)->assertOk();
        $this->assertSame('pending', $payment->fresh()->status, 'A different amount must not count.');

        $this->order = ['order_status' => 'PAID'];
        $this->webhook('unknown-order')->assertOk();
        $this->webhook($payment->order_id)->assertOk();
        $this->assertTrue($payment->fresh()->isPaid());
        $this->assertTrue($this->member->fresh()->hasPaidMembership());

        config(['services.cashfree.secret' => null]);
        $this->webhook($payment->order_id, '')->assertUnauthorized();
    }

    public function test_an_order_paid_in_a_closed_tab_is_counted_before_charging_again(): void
    {
        $this->post('/account/membership', ['plan' => 'annual']);
        $this->order = ['order_status' => 'PAID'];
        $this->post('/account/membership', ['plan' => 'annual'])->assertRedirect('/account/membership');
        $this->assertSame(1, MemberPayment::count());
        $this->assertTrue($this->member->fresh()->hasPaidMembership());
    }

    public function test_renewal_lifetime_and_expiry(): void
    {
        $pay = function (string $plan, string $on) {
            $this->member->payments()->create(['plan' => $plan, 'amount' => 1, 'status' => 'paid', 'paid_at' => $on]);
            $this->member->refresh()->refreshMembership();
        };
        $pay('annual', '2027-01-10 06:00:00');
        $this->assertFalse($this->member->canPay('annual'));
        $this->travelTo('2027-12-01 06:00:00');
        $this->assertTrue($this->member->canPay('annual'));
        $pay('annual', '2027-12-01 06:00:00');
        $this->assertSame('2029-01-09', substr($this->member->membership_until, 0, 10), 'An early renewal keeps the days already paid for.');

        $this->travelTo('2029-01-09 12:00:00');
        $this->assertTrue($this->member->hasPaidMembership());
        $this->assertSame(1, Member::paid()->count());
        $this->travelTo('2029-01-10 12:00:00');
        $this->assertFalse($this->member->hasPaidMembership());
        $this->assertSame(0, Member::paid()->count());

        $pay('lifetime', '2029-01-10 12:00:00');
        $this->assertTrue($this->member->hasPaidMembership());
        $this->assertFalse($this->member->canPay('lifetime'));
    }

    public function test_applicants_cannot_pay_and_others_cannot_see_the_order(): void
    {
        $other = Member::create(['first_name' => 'Other', 'last_name' => 'Test', 'dob' => '1980-03-05', 'mobile' => '9222222222', 'gotra' => 'garg', 'is_active' => true]);
        $payment = $other->payments()->create(['plan' => 'annual', 'amount' => 501, 'status' => 'paid', 'paid_at' => now()]);
        foreach (['pay/', 'receipt/', 'return?order_id='] as $path) {
            $this->get("/account/membership/$path{$payment->order_id}")->assertNotFound();
        }

        $this->member->update(['is_active' => false]);
        $this->app['auth']->forgetGuards();
        $this->post('/account/membership', ['plan' => 'annual']);
        $this->assertSame(1, MemberPayment::count());
    }

    public function test_cashfree_problems_and_missing_keys_are_explained(): void
    {
        $this->createStatus = 500;
        $this->post('/account/membership', ['plan' => 'annual'])->assertRedirect('/account/membership')->assertSessionHas('error');
        $this->assertSame('failed', MemberPayment::sole()->status);

        config(['services.cashfree.app_id' => null]);
        $this->get('/account/membership?lang=en')->assertSee('Online payment is not available yet');
    }

    public function test_admin_sets_fees_records_cash_and_marks_refunds(): void
    {
        setting(['membership.annual_fee' => '750']);
        $this->assertSame([750, 5100], [Site::fee('annual'), Site::fee('lifetime')]);
        $this->get('/account/membership')->assertSee('₹750');

        $this->actingAs(User::factory()->create());
        Livewire::test(ManageMemberPayments::class)
            ->callAction('create', ['member_id' => $this->member->id, 'plan' => 'lifetime', 'amount' => 5100, 'method' => 'cash', 'paid_at' => '2027-01-09'])
            ->assertHasNoActionErrors();
        $payment = MemberPayment::sole();
        $this->assertSame(['paid', 'Ravi Test (KKBJ-'.sprintf('%05d', $this->member->id).')'], [$payment->status, $payment->payer]);
        $this->assertSame('lifetime', $this->member->fresh()->membership_plan);
        Livewire::test(ListMembers::class)->assertSee('Lifetime')->filterTable('paid', false)->assertCanNotSeeTableRecords([$this->member]);

        Livewire::test(ManageMemberPayments::class)->callTableAction('refunded', $payment);
        $this->assertNull($this->member->fresh()->membership_plan);

        $this->member->delete();
        $this->assertSame(1, MemberPayment::count(), 'Payment records outlive the member.');
        $this->get('/admin/member-payments')->assertOk()->assertSee('Ravi Test');
    }

    public function test_admin_makes_any_member_paid_from_the_members_list(): void
    {
        $this->actingAs(User::factory()->create());
        $fee = ['plan' => 'annual', 'amount' => 501, 'method' => 'upi', 'paid_at' => '2027-01-09', 'reference' => 'UPI 42'];
        Livewire::test(ListMembers::class)->callTableAction('recordFee', $this->member, $fee)->assertHasNoTableActionErrors()->assertNotified('Fee recorded for Ravi Test');
        $this->assertSame(['paid', 'upi', 'UPI 42', '501.00'], array_values(MemberPayment::sole()->only('status', 'method', 'reference', 'amount')));
        $this->assertSame('2028-01-08', substr($this->member->fresh()->membership_until, 0, 10));
        $this->assertTrue($this->member->fresh()->isPaidMember());

        // Applicants are approved in the same step, unless the admin switches that off.
        foreach ([['9333333333', false], ['9444444444', true]] as [$mobile, $approve]) {
            $new = Member::create(['first_name' => "New $mobile", 'last_name' => 'Test', 'dob' => '1980-03-05', 'mobile' => $mobile, 'gotra' => 'garg'])->refresh();
            Livewire::test(ListMembers::class)->callTableAction('recordFee', $new, ['plan' => 'lifetime', 'amount' => 5100, 'approve' => $approve] + $fee)->assertHasNoTableActionErrors();
            $this->assertSame([$approve, true], [$new->fresh()->isPaidMember(), $new->fresh()->hasPaidMembership()]);
        }
        Livewire::test(ListMembers::class)->assertTableActionHidden('recordFee', $new->fresh());

        Livewire::test(ListMembers::class)->callTableAction('recordFee', $this->member, ['plan' => 'annual', 'amount' => 0, 'paid_at' => '2027-02-01'] + $fee)->assertHasTableActionErrors(['amount', 'paid_at']);
        $this->assertSame(3, MemberPayment::count());
    }

    public function test_the_qr_code_on_the_card_shows_the_live_membership(): void
    {
        $url = $this->member->cardUrl();
        $this->get('/account?lang=en')->assertSee('Scan to check this membership')->assertSee('viewBox="0 0 300 300"', false);
        $this->assertStringContainsString($url, view('pdf.card', ['member' => $this->member, 'photo' => null, 'logo' => false, 'cropped' => false])->render());

        // Whoever scans it is not logged in.
        $this->app['auth']->forgetGuards();
        $this->flushSession();
        $see = fn () => $this->get("$url?lang=en")->assertOk()->assertHeader('X-Robots-Tag', 'noindex')->assertDontSee('9111111111')->assertDontSee('1980');
        $see()->assertSee('No active paid membership')->assertSee('Approved member, fee not paid')->assertSee('Ravi Test');

        $this->member->payments()->create(['plan' => 'annual', 'amount' => 501, 'status' => 'paid', 'paid_at' => now()]);
        $this->member->refreshMembership();
        $html = $see()->assertSee('Membership is valid')->assertSee('Annual member until 9 January 2028')->getContent();
        $this->assertSame(0, preg_match('/.{0,80}[\x{0900}-\x{097F}]+.{0,80}/u', str_replace('हिन्दी', '', $html), $left), $left[0] ?? '');

        $this->travelTo('2028-01-10 06:00:00');
        $see()->assertDontSee('Membership is valid')->assertSee('Ended on 9 January 2028');

        $this->member->update(['is_active' => false]);
        $see()->assertSee('This card is not valid')->assertDontSee('Ravi');

        $this->get('/card/'.$this->member->member_no.'/0000000000000000')->assertNotFound();
        $this->get(str_replace($this->member->member_no, 'KKBJ-99999', $url))->assertNotFound();
    }

    public function test_english_pages_have_no_hindi_left(): void
    {
        $payment = $this->member->payments()->create(['plan' => 'annual', 'amount' => 501, 'session_id' => 'x']);
        $paid = $this->member->payments()->create(['plan' => 'annual', 'amount' => 501, 'status' => 'paid', 'paid_at' => now()]);
        $this->member->refreshMembership();
        $pages = [$this->get('/account/membership?lang=en')->getContent(), $this->get("/account/membership/pay/{$payment->order_id}?lang=en")->assertOk()->getContent(),
            $this->get('/account?lang=en')->assertSee('Annual member until')->getContent(), view('pdf.receipt', ['payment' => $paid, 'member' => $this->member, 'logo' => false])->render()];
        foreach ($pages as $html) {
            $this->assertSame(0, preg_match('/.{0,80}[\x{0900}-\x{097F}]+.{0,80}/u', str_replace('हिन्दी', '', $html), $left), $left[0] ?? '');
        }
    }

    private function webhook(string $order, string $secret = 'test-secret')
    {
        $body = json_encode(['type' => 'PAYMENT_SUCCESS_WEBHOOK', 'data' => ['order' => ['order_id' => $order]]]);

        return $this->call('POST', '/payments/cashfree/webhook', server: ['CONTENT_TYPE' => 'application/json', 'HTTP_X_WEBHOOK_TIMESTAMP' => '1700000000',
            'HTTP_X_WEBHOOK_SIGNATURE' => base64_encode(hash_hmac('sha256', '1700000000'.$body, $secret, true))], content: $body);
    }

    private function login(): void
    {
        $this->post('/login', ['mobile' => '9111111111', 'password' => 'new secret 1'])->assertRedirect('/account');
    }
}
