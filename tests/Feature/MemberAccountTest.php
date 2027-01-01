<?php

namespace Tests\Feature;

use App\Filament\Resources\MemberUpdateResource\Pages\ListMemberUpdates;
use App\Livewire\ProfileForm;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Member;
use App\Models\MemberUpdate;
use App\Models\Notice;
use App\Models\User;
use App\Support\Site;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class MemberAccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_changes_wait_for_an_admin(): void
    {
        $member = $this->signIn(['other_members' => [['full_name' => 'Asha', 'relation' => 'spouse', 'maritial_status' => 'married']]]);
        $this->get('/account/edit')->assertOk()->assertSeeLivewire(ProfileForm::class);

        Livewire::test(ProfileForm::class)->assertFormSet(['mobile' => '9111111111'])->call('submit')->assertHasNoFormErrors()->assertRedirect('/account');
        $this->assertSame(0, MemberUpdate::count(), 'Saving without a change must not send a request.');

        Livewire::test(ProfileForm::class)->fillForm(['occupation' => 'Doctor', 'mobile' => '9222222222'])->call('submit')->assertHasNoFormErrors();
        $update = MemberUpdate::sole();
        $this->assertEqualsCanonicalizing(['occupation' => 'Doctor', 'mobile' => '9222222222'], $update->new_values);
        $this->assertSame('9111111111', $member->fresh()->mobile);
        $this->get('/account?lang=en')->assertSee('Your change request is with the committee.');
        $this->get('/account/edit')->assertRedirect('/account');
        Livewire::test(ProfileForm::class)->fillForm(['occupation' => 'Pilot'])->call('submit')->assertHasErrors('data.first_name');

        $this->actingAs(User::factory()->create());
        Livewire::test(ListMemberUpdates::class)->assertCanSeeTableRecords([$update])
            ->mountTableAction('approve', $update)->assertSee('9222222222')->callMountedTableAction();

        $this->assertSame(['Doctor', '9222222222'], [$member->fresh()->occupation, $member->fresh()->mobile]);
        $this->assertSame('approved', $update->fresh()->status);
        $this->assertNotNull($update->fresh()->reviewed_by);
        $this->assertCount(1, $member->fresh()->other_members);
    }

    public function test_declined_changes_show_the_reason_and_change_nothing(): void
    {
        $member = $this->signIn();
        $update = MemberUpdate::request($member, ['occupation' => 'Doctor'] + $member->toArray());

        $this->actingAs(User::factory()->create());
        Livewire::test(ListMemberUpdates::class)->callTableAction('decline', $update, ['note' => ''])->assertHasTableActionErrors(['note']);
        Livewire::test(ListMemberUpdates::class)->callTableAction('decline', $update, ['note' => 'Please send proof'])->assertHasNoTableActionErrors();

        $this->assertNull($member->fresh()->occupation);
        $this->get('/account')->assertSee('Please send proof');
        $this->get('/account/edit')->assertOk();
    }

    public function test_approval_is_refused_when_the_number_was_taken_and_requests_can_be_withdrawn(): void
    {
        $member = $this->signIn();
        $update = MemberUpdate::request($member, ['mobile' => '9333333333'] + $member->toArray());
        $this->member(['first_name' => 'Other', 'mobile' => '9333333333']);
        $this->actingAs(User::factory()->create());

        Livewire::test(ListMemberUpdates::class)->callTableAction('approve', $update)->assertNotified('Nothing was changed');
        $this->assertSame('9111111111', $member->fresh()->mobile);
        $this->assertTrue($update->fresh()->isPending());

        $this->post('/account/edit/withdraw')->assertRedirect('/account');
        $this->assertSame(0, MemberUpdate::count());
    }

    public function test_a_new_photo_replaces_the_old_one_only_after_approval(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('uploads/profile_images/old.jpg', 'old');
        $member = $this->signIn(['avatar' => 'uploads/profile_images/old.jpg']);

        Livewire::test(ProfileForm::class)->set('data.avatar', [])->fillForm(['avatar' => UploadedFile::fake()->image('new.jpg')])->call('submit')->assertHasNoFormErrors();
        $new = MemberUpdate::sole()->new_values['avatar'];
        Storage::disk('public')->assertExists([$new, 'uploads/profile_images/old.jpg']);

        MemberUpdate::sole()->approve();
        $this->assertSame($new, $member->fresh()->avatar);
        Storage::disk('public')->assertExists($new)->assertMissing('uploads/profile_images/old.jpg');
    }

    public function test_a_member_cannot_claim_or_delete_someone_elses_photo(): void
    {
        Storage::fake('public');
        foreach (['uploads/profile_images/other.jpg', 'gallery/g.jpg'] as $file) {
            Storage::disk('public')->put($file, 'x');
        }
        $this->member(['first_name' => 'Other', 'mobile' => '9333333333', 'avatar' => 'uploads/profile_images/other.jpg']);
        $this->signIn();

        foreach (['uploads/profile_images/other.jpg', 'gallery/g.jpg', 'uploads/profile_images/../../gallery/g.jpg'] as $path) {
            Livewire::test(ProfileForm::class)->set('data.avatar', ['x' => $path])->call('submit')->assertHasErrors('data.avatar');
            $this->assertSame(0, MemberUpdate::count(), $path);
        }
        Storage::disk('public')->assertExists(['uploads/profile_images/other.jpg', 'gallery/g.jpg']);
    }

    public function test_members_see_everything_except_unshared_numbers_and_blood_groups(): void
    {
        $private = $this->member(['first_name' => 'Private', 'mobile' => '9333333333', 'blood_group' => 'AB-', 'residential_address' => 'Temple Street', 'resident_phone' => '02912345', 'is_active' => true,
            'other_members' => [['full_name' => 'Asha Test', 'relation' => 'spouse', 'maritial_status' => 'married', 'dob' => '1983-07-09', 'blood_group' => 'A1-', 'other_details' => 'For the committee']]]);
        $shared = $this->member(['first_name' => 'Shared', 'mobile' => '9444444444', 'blood_group' => 'O-', 'is_active' => true, 'show_contact' => true]);
        $donor = $this->member(['first_name' => 'Donor', 'mobile' => '9555555555', 'blood_group' => 'B-', 'is_active' => true, 'blood_donor' => true, 'resident_phone' => '02955555',
            'other_members' => [['full_name' => 'Uma Test', 'relation' => 'spouse', 'maritial_status' => 'married', 'blood_group' => 'A2-']]]);
        $waiting = $this->member(['first_name' => 'Waiting', 'mobile' => '9666666666']);

        $this->get('/account/members')->assertRedirect('/login');
        $this->flushSession();
        $this->signIn(['is_active' => true]);

        $this->get('/account/members?lang=en')->assertOk()->assertSee('Private Test')->assertSee('Shared Test')->assertSee('Blood donor B-</i>', false)->assertSee($private->member_no)
            ->assertDontSee('Waiting')->assertDontSee('AB-</i>', false)->assertDontSee('O-</i>', false)->assertDontSee('9333333333');
        $this->get("/account/members/{$private->id}?lang=en")->assertOk()->assertSee('Temple Street')->assertSee('5 March')->assertSee('Asha Test')->assertSee('9 July')
            ->assertDontSee('1980')->assertDontSee('1983')->assertDontSee('9333333333')->assertDontSee('02912345')->assertDontSee('AB-')->assertDontSee('A1-')->assertDontSee('For the committee');
        $this->get("/account/members/{$private->id}/contact")->assertNotFound();
        $this->get("/account/members/{$shared->id}/contact")->assertOk()->assertDownload("{$shared->member_no}.vcf")->assertSee('TEL;TYPE=CELL:+919444444444');
        $this->get("/account/members/{$shared->id}")->assertSee('9444444444')->assertDontSee('O-');
        $this->get("/account/members/{$donor->id}")->assertSee('9555555555')->assertSee('B-')->assertSee('Uma Test')->assertDontSee('02955555')->assertDontSee('A2-');
        $private->update(['show_blood' => true]);
        $this->get("/account/members/{$private->id}")->assertSee('AB-')->assertSee('A1-')->assertDontSee('9333333333');
        $private->update(['show_blood' => false]);
        $this->get("/account/members/{$waiting->id}")->assertNotFound();

        // Searching a blood group never reveals someone who did not offer to donate.
        $this->get('/account/members?blood=AB-')->assertDontSee('Private Test');
        $this->get('/account/members?blood=B-')->assertSee('Donor Test')->assertDontSee('Shared Test');

        // The public pages stay as they were.
        $this->get("/members-detail/{$shared->id}")->assertDontSee('9444444444');
        $this->get("/members-detail/{$private->id}")->assertDontSee('Temple Street')->assertDontSee('Asha Test');
    }

    public function test_applicants_cannot_see_the_directory_or_get_a_card(): void
    {
        $other = $this->member(['first_name' => 'Shared', 'mobile' => '9444444444', 'is_active' => true, 'show_contact' => true]);
        $member = $this->signIn();

        $this->get('/account/members')->assertOk()->assertDontSee('Shared Test');
        $this->get("/account/members/{$other->id}")->assertRedirect('/account/members');
        $this->get('/account/card')->assertRedirect('/account');
        $this->get("/account/members/{$other->id}/contact")->assertNotFound();
        $this->get('/account?lang=en')->assertSee('Membership card')->assertSee('Awaiting approval')->assertDontSee('account/card');

        $member->update(['is_active' => true]);
        auth('member')->forgetUser();
        $member->update(['residential_address' => str_repeat('A very long address, ', 20), 'occupation' => str_repeat('Long job ', 20), 'father_name' => str_repeat('Name ', 20)]);
        $card = view('pdf.card', ['member' => $member, 'photo' => null, 'logo' => false, 'cropped' => false])->render();
        $this->assertStringContainsString('9111111111', $card);
        $this->assertStringNotContainsString('1980', $card, 'The birth date with the mobile number would be a login.');
        $this->assertSame(2, substr_count($this->get('/account/card')->getContent(), '/Type /Page'."\n"));
        $this->assertStringStartsWith('%PDF-', $this->get('/account/card')->assertOk()->assertDownload("{$member->member_no}-card.pdf")->getContent());
    }

    public function test_sharing_choices_are_saved_and_can_be_turned_off(): void
    {
        $member = $this->signIn();
        $this->post('/account/sharing', ['show_contact' => '1', 'is_active' => '1'])->assertRedirect('/account');
        $this->assertSame([true, false, false], [$member->fresh()->show_contact, $member->fresh()->blood_donor, $member->fresh()->is_active]);
        $this->post('/account/sharing')->assertRedirect('/account');
        $this->assertFalse($member->fresh()->show_contact);
    }

    public function test_members_answer_an_event_once_and_can_change_it(): void
    {
        $event = Event::create(['title' => 'Milan', 'venue' => 'Hall', 'start_date' => Site::now()->addDays(3)->toDateString()])->refresh();
        $undated = Event::create(['title' => 'Undated', 'venue' => 'Hall'])->refresh();
        $marked = Event::create(['title' => 'Marked', 'venue' => 'Hall', 'show_as' => 'upcoming']);
        $past = Event::create(['title' => 'Old', 'venue' => 'Hall', 'show_as' => 'past']);
        $member = $this->signIn();

        $this->post("/account/events/{$event->id}", ['attending' => 'yes'])->assertRedirect('/account/events');
        $this->post("/account/events/{$event->id}", ['attending' => 'no']);
        $reply = EventRegistration::sole();
        $this->assertSame([$member->id, 'Ravi Test', false], [$reply->member_id, $reply->full_name, $reply->attending]);
        $this->post("/account/events/{$past->id}", ['attending' => 'yes'])->assertNotFound();
        $this->get('/account/events')->assertOk()->assertSee('Milan')->assertSee('Marked')->assertDontSee('Undated')->assertDontSee('Old');
        $this->post("/account/events/{$undated->id}", ['attending' => 'yes'])->assertNotFound();
        $this->get('/events')->assertOk()->assertSee('account/events', false);
    }

    public function test_english_account_pages_have_no_hindi_left(): void
    {
        $member = $this->signIn(['is_active' => true]);
        Event::create(['title' => 'Milan', 'venue' => 'Hall', 'start_date' => Site::now()->addDay()->toDateString()]);
        Notice::create(['title' => 'Meeting']);
        $check = function (string $html) {
            $this->assertSame(0, preg_match('/.{0,80}[\x{0900}-\x{097F}]+.{0,80}/u', str_replace('हिन्दी', '', $html), $left), $left[0] ?? '');
        };
        foreach (['/account', '/account/edit', '/account/members', "/account/members/{$member->id}", '/account/events'] as $path) {
            $check($this->get("$path?lang=en")->assertOk()->getContent());
        }
        $check(view('pdf.card', ['member' => $member, 'photo' => null, 'logo' => true, 'cropped' => false])->render());
        $update = MemberUpdate::request($member, ['occupation' => 'Doctor'] + $member->toArray());
        $check($this->get('/account?lang=en')->getContent());
        $update->decline('No');
        $check($this->get('/account?lang=en')->getContent());
    }

    public function test_notices_reach_approved_members_until_their_last_day(): void
    {
        $today = Site::now();
        Notice::create(['title' => 'Open notice', 'body' => "<b>One</b>\nTwo", 'show_until' => $today->toDateString()]);
        Notice::create(['title' => 'Expired notice', 'show_until' => $today->copy()->subDay()->toDateString()]);
        Notice::create(['title' => 'Hidden notice', 'is_active' => false]);
        $member = $this->signIn();
        $this->get('/account')->assertDontSee('Open notice');

        $member->update(['is_active' => true]);
        auth('member')->forgetUser();
        $this->get('/account')->assertSee('Open notice')->assertSee('&lt;b&gt;One&lt;/b&gt;', false)->assertDontSee('Expired notice')->assertDontSee('Hidden notice');
    }

    public function test_birthdays_count_across_the_year_end_and_leap_days(): void
    {
        $member = new Member(['dob' => '1980-01-02']);
        foreach (['2026-12-31' => 2, '2027-01-02' => 0, '2027-01-03' => 364] as $day => $expected) {
            $this->travelTo("$day 12:00:00");
            $this->assertSame($expected, $member->daysToBirthday(), $day);
        }
        $this->travelTo('2027-02-28 12:00:00');
        $this->assertSame(1, (new Member(['dob' => '1980-02-29']))->daysToBirthday());
    }

    public function test_an_event_can_be_added_to_a_calendar(): void
    {
        $date = Site::now()->addDays(3);
        $event = Event::create(['title' => 'Milan, 2', 'venue' => 'Hall', 'start_date' => $date->toDateString(), 'start_time' => '18:00'])->refresh();
        $whole = Event::create(['title' => 'Day', 'venue' => 'Hall', 'start_date' => $date->toDateString()])->refresh();
        $this->signIn();

        $this->get("/account/events/{$event->id}/calendar")->assertOk()->assertDownload("event-{$event->id}.ics")
            ->assertSee('DTSTART:'.$date->format('Ymd').'T123000Z')->assertSee('SUMMARY:Milan\\, 2');
        $this->get("/account/events/{$whole->id}/calendar")->assertSee('DTSTART;VALUE=DATE:'.$date->format('Ymd'));
    }

    private function signIn(array $with = []): Member
    {
        $member = $this->member(['password' => 'new secret 1'] + $with);
        $this->post('/login', ['mobile' => '9111111111', 'password' => 'new secret 1'])->assertRedirect('/account');

        return $member->refresh();
    }

    private function member(array $with = []): Member
    {
        return Member::create($with + ['first_name' => 'Ravi', 'last_name' => 'Test', 'dob' => '1980-03-05', 'mobile' => '9111111111', 'gotra' => 'garg']);
    }
}
