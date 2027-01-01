<?php

namespace Tests\Feature;

use App\Filament\Resources\MemberResource\Pages\EditMember;
use App\Filament\Widgets\PendingMembers;
use App\Livewire\MemberForm;
use App\Mail\MemberAlertMail;
use App\Models\MatchProfile;
use App\Models\Member;
use App\Models\MemberMessage;
use App\Models\MemberUpdate;
use App\Models\User;
use App\Support\MemberAlert;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class MemberAlertTest extends TestCase
{
    use RefreshDatabase;

    private Member $ravi;

    private Member $asha;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->ravi = $this->member('Ravi', '9111111111');
        $this->asha = $this->member('Asha', '9222222222');
    }

    public function test_an_address_gets_alerts_only_after_it_is_confirmed(): void
    {
        $this->asha->forceFill(['email' => null, 'email_verified_at' => null])->saveQuietly();
        $this->as($this->asha)->post('/account/alerts', ['email' => 'not an email', 'email_alerts' => '1'])->assertSessionHasErrors('email');
        $this->post('/account/alerts', ['email' => ' New@Example.com ', 'email_alerts' => '1'])->assertSessionHas('success');
        $this->assertSame('new@example.com', $this->asha->fresh()->email);
        $link = null;
        Mail::assertSent(MemberAlertMail::class, function (MemberAlertMail $mail) use (&$link) {
            $link = $mail->link;

            return $mail->hasTo('new@example.com') && $mail->offLink === null && ! str_contains($mail->render(), 'Asha');
        });
        $this->assertStringStartsWith(config('app.url').'/alerts/', $link);

        $this->sendMessage($this->ravi, $this->asha);
        Mail::assertSentCount(1);

        // Looking at the link is not enough, and a changed link does nothing.
        $this->app['auth']->forgetGuards();
        $this->flushSession();
        $this->get($link)->assertOk()->assertSee('new@example.com');
        $this->assertNull($this->asha->fresh()->email_verified_at);
        $this->post(str_replace("/alerts/{$this->asha->id}/", "/alerts/{$this->ravi->id}/", $link))->assertForbidden();
        $this->post($link)->assertOk();
        $this->assertNotNull($this->asha->fresh()->email_verified_at);

        // A new address starts again, and the old link is dead.
        $this->asha->fresh()->update(['email' => 'other@example.com']);
        $this->assertNull($this->asha->fresh()->email_verified_at);
        $this->post($link)->assertForbidden();
        $this->travel(8)->days();
        $this->get(MemberAlert::link($this->asha->fresh(), 'confirm'))->assertOk();
        $old = MemberAlert::link($this->asha->fresh(), 'confirm');
        $this->travel(8)->days();
        $this->post($old)->assertForbidden();
    }

    public function test_confirmation_emails_are_limited(): void
    {
        $this->asha->forceFill(['email_verified_at' => null])->saveQuietly();
        $this->as($this->asha);
        foreach (range(1, 3) as $ignored) {
            $this->post('/account/alerts/resend')->assertSessionHas('success');
        }
        $this->post('/account/alerts/resend')->assertSessionHas('error');
        Mail::assertSentCount(3);
    }

    public function test_messages_and_number_requests(): void
    {
        $this->sendMessage($this->ravi, $this->asha, 'Top secret words');
        $this->sendMessage($this->ravi, $this->asha, 'Second line');
        Mail::assertSentCount(1);
        Mail::assertSent(MemberAlertMail::class, fn (MemberAlertMail $mail) => $mail->hasTo('asha@example.com') && str_contains($mail->title, 'Ravi') && ! str_contains($mail->render(), 'Top secret') && str_ends_with($mail->link, "/account/messages/{$this->ravi->id}"));
        MemberMessage::query()->update(['read_at' => now()]);
        $this->sendMessage($this->ravi, $this->asha);
        Mail::assertSentCount(2);

        $this->post("/account/members/{$this->asha->id}/number");
        $this->post("/account/members/{$this->asha->id}/number");
        Mail::assertSentCount(3);
        $request = $this->ravi->links()->sole();
        $this->as($this->asha)->post("/account/number-requests/{$request->id}", ['answer' => 'no']);
        Mail::assertSentCount(3);
        $this->post("/account/number-requests/{$request->id}", ['answer' => 'yes']);
        Mail::assertSent(MemberAlertMail::class, fn (MemberAlertMail $mail) => $mail->hasTo('ravi@example.com') && ! str_contains($mail->render(), '9222222222'));
        Mail::assertSentCount(4);
    }

    public function test_marriage_interests(): void
    {
        $bride = $this->profile($this->asha, 'Meera', 'female');
        $groom = $this->profile($this->ravi, 'Aman', 'male');
        $this->as($this->ravi)->post("/account/matrimonial/{$bride->id}/interest", ['from' => $groom->id]);
        Mail::assertSent(MemberAlertMail::class, fn (MemberAlertMail $mail) => $mail->hasTo('asha@example.com') && str_contains($mail->render(), 'Meera') && ! str_contains($mail->render(), 'Secretname') && ! str_contains($mail->render(), 'Aman'));
        // Taking it back and asking again does not send another email.
        $this->post('/account/matrimonial/interests/'.$bride->interests()->sole()->id, ['answer' => 'withdraw']);
        $this->post("/account/matrimonial/{$bride->id}/interest", ['from' => $groom->id]);
        Mail::assertSentCount(1);

        $this->as($this->asha)->post('/account/matrimonial/interests/'.$bride->interests()->sole()->id, ['answer' => 'accept']);
        $this->post('/account/matrimonial/interests/'.$bride->interests()->sole()->id, ['answer' => 'accept']);
        Mail::assertSentCount(2);
        Mail::assertSent(MemberAlertMail::class, fn (MemberAlertMail $mail) => $mail->hasTo('ravi@example.com') && str_ends_with($mail->link, "/account/matrimonial/{$bride->id}"));
    }

    public function test_committee_decisions_in_the_members_language(): void
    {
        $this->actingAs(User::factory()->create());
        $this->asha->updateQuietly(['is_active' => false, 'lang' => 'en']);
        Livewire::test(PendingMembers::class)->callTableAction('approve', $this->asha);
        Mail::assertSent(MemberAlertMail::class, fn (MemberAlertMail $mail) => $mail->title === 'Your membership is approved' && $mail->hasTo('asha@example.com'));

        MemberUpdate::request($this->ravi, ['occupation' => 'Teacher'] + $this->ravi->only(array_keys(MemberUpdate::LABELS)))->decline('Add a clear photo');
        Mail::assertSent(MemberAlertMail::class, fn (MemberAlertMail $mail) => $mail->hasTo('ravi@example.com') && str_contains($mail->title, 'समिति') && str_contains($mail->render(), 'Add a clear photo'));
        MemberUpdate::request($this->ravi, ['occupation' => 'Teacher'] + $this->ravi->only(array_keys(MemberUpdate::LABELS)))->approve();

        $profile = $this->profile($this->asha, 'Meera', 'female');
        $profile->forceFill(['status' => 'pending'])->save();
        $profile->decide('approved', $profile->version());
        $profile->decide('declined', $profile->version(), 'Wrong age');
        Mail::assertSent(MemberAlertMail::class, fn (MemberAlertMail $mail) => $mail->title === 'The marriage profile was not approved' && str_contains($mail->render(), 'Wrong age'));
        Mail::assertSentCount(5);

        // English emails have no Hindi left, apart from the name of the Samaj in the settings.
        Mail::sent(MemberAlertMail::class, fn (MemberAlertMail $mail) => $mail->hasTo('asha@example.com'))
            ->each(fn (MemberAlertMail $mail) => $this->assertDoesNotMatchRegularExpression('/[\x{0900}-\x{097F}]/u', preg_replace('/font-family:[^;]+/', '', $mail->render())));
    }

    public function test_renewal_reminders_are_sent_once_per_stage(): void
    {
        $this->travelTo('2027-03-01 06:00:00');
        $this->asha->updateQuietly(['membership_plan' => 'annual', 'membership_until' => '2027-04-15']);
        $this->ravi->updateQuietly(['membership_plan' => 'lifetime']);
        $expected = ['2027-03-15' => 0, '2027-03-16' => 1, '2027-03-17' => 1, '2027-04-07' => 1, '2027-04-10' => 2, '2027-04-15' => 2, '2027-04-16' => 3, '2027-04-20' => 3, '2027-05-20' => 3];
        foreach ($expected as $day => $total) {
            $this->travelTo("$day 06:00:00");
            $this->artisan('members:renewal-reminders')->assertSuccessful();
            Mail::assertSentCount($total);
        }

        // A renewed membership is a new round.
        $this->asha->fresh()->updateQuietly(['membership_until' => '2028-04-15']);
        $this->artisan('members:renewal-reminders');
        Mail::assertSentCount(3);
    }

    public function test_alerts_can_be_turned_off_from_the_email(): void
    {
        $this->sendMessage($this->ravi, $this->asha);
        $mail = Mail::sent(MemberAlertMail::class)->sole();
        $this->assertSame('List-Unsubscribe=One-Click', $mail->headers()->text['List-Unsubscribe-Post']);
        $this->app['auth']->forgetGuards();
        $this->get($mail->offLink)->assertOk();
        $this->assertTrue($this->asha->fresh()->email_alerts);
        $this->post($mail->offLink, ['List-Unsubscribe' => 'One-Click'])->assertOk();
        $this->assertFalse($this->asha->fresh()->email_alerts);

        MemberMessage::query()->delete();
        $this->sendMessage($this->ravi, $this->asha);
        Mail::assertSentCount(1);
    }

    public function test_login_returns_to_the_page_from_the_email(): void
    {
        $login = ['mobile' => '9222222222', 'password' => 'new secret 1'];
        $this->get("/account/messages/{$this->ravi->id}")->assertRedirect('/login');
        $this->post('/login', $login)->assertRedirect("/account/messages/{$this->ravi->id}");
        $this->post('/logout');
        $this->post('/login', $login)->assertRedirect('/account');
    }

    public function test_registration_and_admin_send_the_confirmation_link(): void
    {
        Livewire::test(MemberForm::class)->fillForm(['first_name' => 'New', 'last_name' => 'Person', 'dob' => '1990-01-01', 'mobile' => '9333333333', 'gotra' => 'garg', 'email' => 'new@example.com'])
            ->call('submit')->assertHasNoFormErrors()->assertRedirect('/registration-success');
        $this->assertNull(Member::where('mobile', '9333333333')->sole()->email_verified_at);
        Mail::assertSent(MemberAlertMail::class, fn (MemberAlertMail $mail) => $mail->hasTo('new@example.com'));
        $this->get('/registration-success')->assertOk();

        $this->actingAs(User::factory()->create());
        Livewire::test(EditMember::class, ['record' => $this->asha->id])->assertFormSet(['email' => 'asha@example.com'])->call('save')->assertHasNoFormErrors();
        $this->assertNotNull($this->asha->fresh()->email_verified_at);
        Mail::assertSentCount(1);
        Livewire::test(EditMember::class, ['record' => $this->asha->id])->fillForm(['email' => 'changed@example.com'])->call('save')->assertHasNoFormErrors();
        $this->assertNull($this->asha->fresh()->email_verified_at);
        Mail::assertSentCount(2);
    }

    public function test_other_members_never_see_the_address_and_pages_are_translated(): void
    {
        $this->as($this->ravi)->get("/account/members/{$this->asha->id}?lang=en")->assertOk()->assertDontSee('asha@example.com');
        $this->get('/account/members?lang=en')->assertDontSee('asha@example.com');
        $pages = ['/account', MemberAlert::link($this->ravi->refresh(), 'off')];
        $this->ravi->updateQuietly(['lang' => 'en']);
        $pages[1] = MemberAlert::link($this->ravi, 'off');
        foreach ($pages as $page) {
            $html = str_replace('हिन्दी', '', $this->get($page.(str_contains($page, '?') ? '' : '?lang=en'))->assertOk()->getContent());
            $this->assertSame(0, preg_match('/.{0,60}[\x{0900}-\x{097F}]+.{0,60}/u', $html, $left), $left[0] ?? '');
        }
        $this->assertSame('en', $this->ravi->fresh()->lang);
    }

    private function sendMessage(Member $from, Member $to, string $body = 'Hello'): void
    {
        $this->as($from)->post("/account/messages/{$to->id}", ['body' => $body])->assertSessionHasNoErrors();
    }

    private function profile(Member $owner, string $name, string $gender): MatchProfile
    {
        $profile = new MatchProfile;
        $profile->forceFill(['status' => 'approved', 'reviewed_at' => now(), 'member_id' => $owner->id, 'relation' => 'son', 'gender' => $gender, 'first_name' => $name, 'last_name' => 'Secretname', 'dob' => '1998-04-17',
            'marital_status' => 'unmarried', 'gotra' => 'garg', 'education' => 'MA', 'occupation' => 'Teacher', 'city' => 'Jodhpur'])->save();

        return $profile->refresh();
    }

    private function as(Member $member): static
    {
        $this->app['auth']->forgetGuards();
        $this->flushSession();
        $this->post('/login', ['mobile' => $member->mobile, 'password' => 'new secret 1'])->assertRedirect('/account');

        return $this;
    }

    private function member(string $name, string $mobile): Member
    {
        $member = Member::create(['first_name' => $name, 'last_name' => 'Test', 'dob' => '1980-03-05', 'mobile' => $mobile, 'gotra' => 'garg', 'password' => 'new secret 1', 'is_active' => true, 'membership_plan' => 'lifetime', 'email' => strtolower($name).'@example.com']);
        $member->forceFill(['email_verified_at' => now()])->save();

        return $member->refresh();
    }
}
