<?php

namespace Tests\Feature;

use App\Filament\Resources\MatchProfileResource\Pages\ListMatchProfiles;
use App\Models\MatchInterest;
use App\Models\MatchProfile;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class MatrimonialTest extends TestCase
{
    use RefreshDatabase;

    private Member $ravi;

    private Member $asha;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->ravi = $this->member('Ravi', '9111111111');
        $this->asha = $this->member('Asha', '9222222222');
    }

    public function test_only_paid_members_get_in(): void
    {
        $profile = $this->profile($this->asha, ['photo' => 'match/a.jpg', 'hide_photo' => false]);
        Storage::disk('local')->put('match/a.jpg', 'x');
        $this->get("/matrimonial-photo/{$profile->id}")->assertNotFound();

        $unpaid = $this->member('Unpaid', '9333333333', false);
        $this->as($unpaid)->get('/account/matrimonial?lang=en')->assertOk()->assertSee('This section is for paid members')->assertDontSee('Meera');
        foreach (['mine', 'new', $profile->id] as $page) {
            $this->get("/account/matrimonial/$page")->assertRedirect('/account/matrimonial');
        }
        $this->post('/account/matrimonial/new', $this->input())->assertRedirect('/account/matrimonial');
        $this->get("/matrimonial-photo/{$profile->id}")->assertNotFound();
        $this->assertSame(1, MatchProfile::count());

        $this->as($this->ravi)->get('/account/matrimonial')->assertSee('Meera');
        $this->get("/matrimonial-photo/{$profile->id}")->assertOk();

        // When the owner's membership ends, the profile disappears for others.
        $this->asha->update(['membership_plan' => null]);
        $this->get('/account/matrimonial')->assertDontSee('Meera');
        $this->get("/account/matrimonial/{$profile->id}")->assertNotFound();
        $this->get("/matrimonial-photo/{$profile->id}")->assertNotFound();
    }

    public function test_a_profile_waits_for_the_committee_and_again_after_changes(): void
    {
        $this->as($this->asha)->post('/account/matrimonial/new', $this->input(['photo' => UploadedFile::fake()->image('me.png', 2000, 1000), 'hide_photo' => '1', 'status' => 'approved']))
            ->assertSessionHasNoErrors()->assertRedirect('/account/matrimonial/mine');
        $profile = MatchProfile::sole();
        $this->assertSame(['pending', $this->asha->id], [$profile->status, $profile->member_id]);
        $this->assertSame([1200, 600], array_slice(getimagesizefromstring(Storage::disk('local')->get($profile->photo)), 0, 2));

        $this->as($this->ravi)->get("/account/matrimonial/{$profile->id}")->assertNotFound();
        $this->get("/account/matrimonial/{$profile->id}/edit")->assertNotFound();
        $this->post("/account/matrimonial/{$profile->id}/change", ['action' => 'delete'])->assertNotFound();

        $this->actingAs(User::factory()->create());
        $this->get("/matrimonial-photo/{$profile->id}")->assertOk();
        Livewire::test(ListMatchProfiles::class)->assertCanSeeTableRecords([$profile])->mountTableAction('approve', $profile)->assertSee('9222222222')->callMountedTableAction();
        $this->assertSame('approved', $profile->fresh()->status);
        $this->app['auth']->guard('web')->logout();
        $this->as($this->ravi)->get("/account/matrimonial/{$profile->id}")->assertOk();

        // Who sees the photo is the family's choice; any other change is checked again.
        $this->as($this->asha)->post("/account/matrimonial/{$profile->id}/edit", $this->input());
        $this->assertSame(['approved', false], [$profile->fresh()->status, $profile->fresh()->hide_photo]);
        $this->post("/account/matrimonial/{$profile->id}/edit", $this->input(['city' => 'Pali']));
        $this->assertSame('pending', $profile->fresh()->status);

        $this->post("/account/matrimonial/{$profile->id}/change", ['action' => 'resume']);
        $this->assertSame('pending', $profile->fresh()->status, 'Showing again must not skip the approval.');
        $photo = $profile->photo;
        $this->post("/account/matrimonial/{$profile->id}/change", ['action' => 'delete']);
        Storage::disk('local')->assertMissing($photo);
    }

    public function test_an_admin_cannot_approve_text_they_did_not_read(): void
    {
        $profile = $this->profile($this->asha, ['status' => 'pending']);
        $this->actingAs(User::factory()->create());
        $page = Livewire::test(ListMatchProfiles::class)->mountTableAction('approve', $profile);
        MatchProfile::find($profile->id)->update(['about' => 'Something new']);
        $page->callMountedTableAction()->assertNotified('Nothing was changed');
        $this->assertSame('pending', $profile->fresh()->status);

        Livewire::test(ListMatchProfiles::class)->callTableAction('decline', $profile->fresh(), ['note' => 'Add education'])->assertHasNoTableActionErrors();
        $this->assertSame(['declined', 'Add education'], [$profile->fresh()->status, $profile->fresh()->note]);
        $this->as($this->asha)->get('/account/matrimonial/mine')->assertSee('Add education');
    }

    public function test_contact_details_open_only_after_the_other_family_accepts(): void
    {
        $bride = $this->profile($this->asha, ['photo' => 'match/a.jpg', 'dob' => '2000-04-17', 'birth_place' => 'Bikaner']);
        Storage::disk('local')->put('match/a.jpg', 'x');
        $groom = $this->profile($this->ravi, ['first_name' => 'Aman', 'gender' => 'male']);
        $hidden = function () use ($bride) {
            $this->get('/account/matrimonial')->assertDontSee('Secretname');
            $this->get("/account/matrimonial/{$bride->id}?lang=en")->assertOk()->assertSee('Meera')->assertDontSee('Secretname')->assertDontSee('9222222222')->assertDontSee('Asha Test')->assertDontSee('17 April')->assertDontSee('Bikaner');
            $this->get("/matrimonial-photo/{$bride->id}")->assertNotFound();
        };
        $this->as($this->ravi);
        $hidden();
        $this->post("/account/matrimonial/{$bride->id}/interest", ['from' => $groom->id])->assertSessionHas('success');
        $interest = MatchInterest::sole();
        $hidden();
        // The asking family cannot accept for the other one.
        $this->post("/account/matrimonial/interests/{$interest->id}", ['answer' => 'accept'])->assertNotFound();

        $this->assertSame(1, $this->asha->waitingInterests());
        $this->as($this->asha)->get('/account/matrimonial/mine')->assertSee('Aman')->assertDontSee('9111111111');
        $this->post("/account/matrimonial/interests/{$interest->id}", ['answer' => 'accept'])->assertSessionHas('success');
        $this->get("/account/matrimonial/{$groom->id}")->assertSee('9111111111');

        $this->as($this->ravi)->get("/account/matrimonial/{$bride->id}?lang=en")->assertSee('Secretname')->assertSee('9222222222')->assertSee('Bikaner');
        $this->get("/matrimonial-photo/{$bride->id}")->assertOk();
        $third = $this->member('Third', '9444444444');
        $this->as($third);
        $hidden();

        $this->as($this->asha)->post("/account/matrimonial/interests/{$interest->id}", ['answer' => 'decline']);
        $this->as($this->ravi);
        $hidden();
        $this->post("/account/matrimonial/interests/{$interest->id}", ['answer' => 'withdraw']);
        $this->assertSame('declined', MatchInterest::sole()->status, 'A refused interest cannot be cleared and sent again.');
    }

    public function test_interest_rules_and_blocking(): void
    {
        $bride = $this->profile($this->asha);
        $sister = $this->profile($this->ravi, ['first_name' => 'Gita']);
        $groom = $this->profile($this->ravi, ['first_name' => 'Aman', 'gender' => 'male', 'status' => 'pending']);
        $this->as($this->ravi);
        foreach ([$sister->id, $groom->id, $bride->id] as $from) {
            $this->post("/account/matrimonial/{$bride->id}/interest", ['from' => $from])->assertNotFound();
        }
        $groom->forceFill(['status' => 'approved'])->save();
        $this->post("/account/matrimonial/{$bride->id}/interest", ['from' => $groom->id]);
        $this->as($this->asha)->post("/account/matrimonial/{$groom->id}/interest", ['from' => $bride->id]);
        $this->assertSame(1, MatchInterest::count());

        $this->post("/account/members/{$this->ravi->id}/block");
        $this->assertSame(0, MatchInterest::count());
        $this->get('/account/matrimonial')->assertDontSee('Aman');
        $this->as($this->ravi)->get("/account/matrimonial/{$bride->id}")->assertNotFound();
    }

    public function test_the_form_refuses_minors_contact_details_and_bad_files(): void
    {
        $this->as($this->asha);
        $bad = [
            'dob' => ['dob' => now()->subYears(17)->toDateString()],
            'about' => ['about' => 'Call 98290 12-399 today'],
            'family' => ['family' => 'write to me@example.com'],
            'consent' => ['consent' => null],
            'photo' => ['photo' => UploadedFile::fake()->create('x.jpg', 10, 'image/jpeg')],
        ];
        foreach ($bad as $field => $change) {
            $this->post('/account/matrimonial/new', $this->input($change))->assertSessionHasErrors($field);
        }
        $this->post('/account/matrimonial/new', $this->input(['gender' => 'male', 'dob' => now()->subYears(20)->toDateString()]))->assertSessionHasErrors('dob');
        $this->assertSame(0, MatchProfile::count());
    }

    public function test_filters_and_the_login_date_stays_hidden(): void
    {
        $young = $this->profile($this->asha, ['first_name' => 'Young', 'dob' => now()->subYears(22)->toDateString(), 'gotra' => 'garg']);
        $this->profile($this->asha, ['first_name' => 'Older', 'dob' => now()->subYears(35)->toDateString(), 'gotra' => 'kashyap', 'city' => 'Pali']);
        $self = $this->profile($this->asha, ['first_name' => 'Asha', 'dob' => '1980-03-05', 'relation' => 'self']);
        $groom = $this->profile($this->ravi, ['first_name' => 'Aman', 'gender' => 'male', 'gotra' => 'garg']);
        $this->as($this->ravi);
        $this->get('/account/matrimonial?min=22&max=22')->assertSee('Young')->assertDontSee('Older');
        $this->get('/account/matrimonial?min=23')->assertDontSee('Young')->assertSee('Older');
        $this->get('/account/matrimonial?other_gotra=1')->assertDontSee('Young')->assertSee('Older');
        $this->get('/account/matrimonial?q=Pali')->assertDontSee('Young')->assertSee('Older');

        MatchInterest::create(['from_id' => $groom->id, 'to_id' => $self->id, 'status' => 'accepted']);
        $this->get("/account/matrimonial/{$self->id}?lang=en")->assertSee('9222222222')->assertSee('Ask the family')->assertDontSee('1980');

        $this->asha->delete();
        $this->assertSame(1, MatchProfile::count());
    }

    public function test_english_pages_have_no_hindi_left(): void
    {
        $bride = $this->profile($this->asha);
        $groom = $this->profile($this->ravi, ['first_name' => 'Aman', 'gender' => 'male']);
        $unpaid = $this->member('Unpaid', '9333333333', false);
        $check = function (string $path) {
            $html = $this->get("$path?lang=en")->assertOk()->getContent();
            $this->assertSame(0, preg_match('/.{0,80}[\x{0900}-\x{097F}]+.{0,80}/u', str_replace('हिन्दी', '', $html), $left), $path.': '.($left[0] ?? ''));
        };
        $this->as($this->ravi);
        foreach (['', '/mine', '/new', "/{$bride->id}", "/{$groom->id}", "/{$groom->id}/edit"] as $page) {
            $check("/account/matrimonial$page");
        }
        foreach (['pending', 'accepted', 'declined'] as $status) {
            MatchInterest::updateOrCreate(['from_id' => $bride->id, 'to_id' => $groom->id], ['status' => $status]);
            $check('/account/matrimonial/mine');
            $check("/account/matrimonial/{$bride->id}");
        }
        $this->as($unpaid);
        $check('/account/matrimonial');
    }

    private function input(array $with = []): array
    {
        return array_filter($with + ['relation' => 'daughter', 'gender' => 'female', 'first_name' => 'Meera', 'last_name' => 'Secretname', 'dob' => '2000-04-17', 'marital_status' => 'unmarried',
            'gotra' => 'garg', 'education' => 'MA', 'occupation' => 'Teacher', 'city' => 'Jodhpur', 'consent' => '1'], fn ($value) => $value !== null);
    }

    private function profile(Member $owner, array $with = []): MatchProfile
    {
        $profile = new MatchProfile;
        $profile->forceFill($with + ['status' => 'approved', 'reviewed_at' => now(), 'member_id' => $owner->id] + collect($this->input())->except('consent')->all())->save();

        return $profile->refresh();
    }

    private function as(Member $member): static
    {
        $this->app['auth']->forgetGuards();
        $this->flushSession();
        $this->post('/login', ['mobile' => $member->mobile, 'password' => 'new secret 1'])->assertRedirect('/account');

        return $this;
    }

    private function member(string $name, string $mobile, bool $paid = true): Member
    {
        return Member::create(['first_name' => $name, 'last_name' => 'Test', 'dob' => '1980-03-05', 'mobile' => $mobile, 'gotra' => 'garg', 'password' => 'new secret 1', 'is_active' => true, 'membership_plan' => $paid ? 'lifetime' : null])->refresh();
    }
}
