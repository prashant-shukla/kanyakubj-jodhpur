<?php

namespace Tests\Feature;

use App\Filament\Resources\MatchProfileResource\Pages\ListMatchProfiles;
use App\Jobs\SendMemberAlert;
use App\Models\MatchInterest;
use App\Models\MatchProfile;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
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

    public function test_gunas_are_shown_sorted_and_filtered(): void
    {
        $own = $this->profile($this->ravi, ['first_name' => 'Aman', 'gender' => 'male', 'dob' => '1998-06-10', 'nakshatra' => 'pushya', 'rashi' => null]);
        $good = $this->profile($this->asha, ['first_name' => 'Meera', 'nakshatra' => 'rohini', 'rashi' => 'vrishabh']);
        $low = $this->profile($this->asha, ['first_name' => 'Radha', 'nakshatra' => 'anuradha', 'rashi' => 'vrishchik']);
        $none = $this->profile($this->asha, ['first_name' => 'Gita', 'nakshatra' => 'krittika', 'rashi' => null]); // lies in two signs
        $this->assertSame([27.0, null], [$own->gunas($good)['total'], $own->gunas($none)]);
        $this->assertSame(27.0, $good->gunas($own)['total']);
        $this->assertLessThan(18, $own->gunas($low)['total']);

        $this->as($this->ravi)->get('/account/matrimonial?sort=guna&lang=en')->assertSeeInOrder(['Meera', 'Gunas: 27 / 36', 'Radha', 'Gita']);
        $this->get('/account/matrimonial?guna=1')->assertSee('Meera')->assertDontSee('Radha')->assertDontSee('Gita');
        $this->get("/account/matrimonial/{$good->id}?lang=en")->assertSee('Gunas with Aman: 27 / 36')->assertSee('Moon sign')->assertDontSee('Amount')
            ->assertSee('Graha Maitri')->assertSee('0.5 / 5')->assertDontSee('dosha');
        $this->get("/account/matrimonial/{$low->id}?lang=en")->assertSee('There is a Nadi dosha: both have the same Nadi.')->assertSee('This is below 18');
        $this->get("/account/matrimonial/{$none->id}?lang=en")->assertSee('This family has not yet given');

        $own->update(['nakshatra' => null]);
        $this->get("/account/matrimonial/{$good->id}?lang=en")->assertSee('Add the moon sign and birth star of Aman');
        $this->get('/account/matrimonial?guna=1')->assertSee('Radha');
    }

    public function test_star_and_sign_come_from_the_birth_time_and_must_agree(): void
    {
        $this->as($this->member('Unpaid', '9333333333', false))->post('/account/matrimonial/star', ['dob' => '1992-10-16', 'birth_time' => '08:30'])->assertRedirect('/account/matrimonial');

        $this->as($this->asha)->postJson('/account/matrimonial/star', ['dob' => '1992-10-16', 'birth_time' => '08:30'])->assertOk()
            ->assertJson(['rashi' => 'vrishabh', 'nakshatra' => 'rohini']);
        $this->postJson('/account/matrimonial/star', ['dob' => '1992-10-16'])->assertUnprocessable();

        $this->post('/account/matrimonial/new', $this->input(['rashi' => 'mesh', 'nakshatra' => 'rohini']))->assertSessionHasErrors('nakshatra');
        $this->post('/account/matrimonial/new', $this->input(['rashi' => 'vrishabh', 'nakshatra' => 'rohini']))->assertSessionHasNoErrors();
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

    public function test_matches_are_compared_with_both_families_preferences_and_sorted(): void
    {
        $age = fn (int $years) => now()->subYears($years)->subDays(5)->toDateString();
        $groom = $this->profile($this->ravi, ['first_name' => 'Aman', 'gender' => 'male', 'dob' => $age(28), 'gotra' => 'kashyap', 'pref_age_min' => 22, 'pref_age_max' => 26, 'pref_education' => 4, 'pref_diet' => 'veg', 'pref_manglik' => 'yes', 'pref_city' => 'Pali, jodhpur']);
        $poor = $this->profile($this->asha, ['first_name' => 'Poorfit', 'dob' => $age(35), 'education_level' => 2, 'diet' => 'nonveg', 'manglik' => 'no', 'city' => 'Agra', 'gotra' => 'kashyap']);
        $good = $this->profile($this->asha, ['first_name' => 'Goodfit', 'dob' => $age(24), 'education_level' => 5, 'diet' => 'veg', 'manglik' => 'partial', 'pref_age_max' => 27]);
        $open = $this->profile($this->asha, ['first_name' => 'Openfit', 'dob' => $age(24)]);

        $this->assertSame([true, true, true, true, true], array_values($groom->compare($good)));
        $this->assertSame([false, false, false, false, false], array_values($groom->compare($poor)));
        $this->assertSame([true, null, null, null, true], array_values($groom->compare($open)), 'What a family left empty is not held against it.');
        $this->assertSame([86, 0, 100], [$groom->matchPercent($good), $groom->matchPercent($poor), $groom->matchPercent($open)]);
        $this->assertSame(86, $good->matchPercent($groom), 'Both families see the same number.');
        $this->assertNull($poor->matchPercent($this->profile($this->ravi, ['gender' => 'male'])));

        $this->as($this->ravi)->get('/account/matrimonial')->assertSeeInOrder(['Openfit', 'Goodfit', 'Poorfit']);
        $this->get('/account/matrimonial?sort=old')->assertSeeInOrder(['Poorfit', 'Goodfit']);
        $this->get("/account/matrimonial/{$good->id}?lang=en")->assertSee('86% match with Aman');
        foreach (['level=4', 'diet=veg', 'manglik=partial', 'level=4&diet=veg&sort=bad'] as $query) {
            $this->get("/account/matrimonial?$query")->assertSee('Goodfit')->assertDontSee('Poorfit')->assertDontSee('Openfit');
        }
        $this->get('/account/matrimonial?photo=1')->assertDontSee('Goodfit');
        $this->get('/account/matrimonial?diet[]=x&list[]=saved&q[]=1&tall=abc')->assertOk();
    }

    public function test_saving_hiding_and_reporting(): void
    {
        $bride = $this->profile($this->asha);
        $pending = $this->profile($this->asha, ['status' => 'pending']);
        $url = "/account/matrimonial/{$bride->id}";
        $this->as($this->ravi)->get($url)->assertOk();
        $this->get($url);
        $this->post("$url/mark", ['mark' => 'saved'])->assertSessionHas('success');
        $this->get('/account/matrimonial?list=saved')->assertSee('Meera');
        $this->post("/account/matrimonial/{$pending->id}/mark", ['mark' => 'saved'])->assertNotFound();
        $this->post("/account/matrimonial/{$pending->id}/report", ['reason' => 'false'])->assertNotFound();
        $this->as($this->asha)->get('/account/matrimonial/mine?lang=en')->assertSee('Opened by 1 members')->assertSee('Saved by 1')->assertDontSee('Ravi');

        $this->as($this->ravi)->post("$url/mark", ['mark' => 'skipped']);
        $this->get('/account/matrimonial?gender=female')->assertDontSee('Meera')->assertSee('list=skipped');
        $this->get('/account/matrimonial?list=skipped')->assertSee('Meera');
        $this->post("$url/mark", ['mark' => 'none']);
        $this->get('/account/matrimonial')->assertSee('Meera');

        $this->post("$url/report", ['reason' => 'nonsense'])->assertSessionHasErrors('reason');
        $this->post("$url/report", ['reason' => 'married', 'details' => 'Wedding was in May'])->assertSessionHas('success');
        $this->as($this->asha)->get('/account/matrimonial/mine')->assertDontSee('Wedding was in May');
        $this->actingAs(User::factory()->create());
        Livewire::test(ListMatchProfiles::class)->set('activeTab', 'reported')->assertCanSeeTableRecords([$bride])
            ->mountTableAction('checked', $bride)->assertSee('Wedding was in May')->callMountedTableAction()->assertCanNotSeeTableRecords([$bride]);
        $this->assertNotNull($bride->reports()->sole()->handled_at);
    }

    public function test_more_photos_follow_the_same_rules_as_the_main_one(): void
    {
        $image = fn () => UploadedFile::fake()->image('a.jpg', 300, 400);
        $this->as($this->asha)->post('/account/matrimonial/new', $this->input(['photo' => $image(), 'more' => [$image(), $image()], 'hide_photo' => '1']))->assertSessionHasNoErrors();
        $profile = MatchProfile::sole();
        $keys = array_keys($profile->photos());
        $this->assertCount(3, $keys);
        $profile->forceFill(['status' => 'approved'])->save();
        $this->get("/matrimonial-photo/{$profile->id}/{$keys[2]}")->assertOk();

        $this->as($this->ravi)->get("/account/matrimonial/{$profile->id}")->assertOk()->assertDontSee($keys[1]);
        $this->get("/matrimonial-photo/{$profile->id}/{$keys[1]}")->assertNotFound();
        $profile->update(['hide_photo' => false]);
        $this->get("/account/matrimonial/{$profile->id}")->assertSee($keys[1]);
        $this->get("/matrimonial-photo/{$profile->id}/{$keys[1]}")->assertOk();
        $this->get("/matrimonial-photo/{$profile->id}/pwrong")->assertNotFound();

        // Preferences are the family's own choice; a new or removed photo is checked again.
        $edit = "/account/matrimonial/{$profile->id}/edit";
        $this->as($this->asha)->post($edit, $this->input(['pref_age_min' => 22]))->assertSessionHasNoErrors();
        $this->assertSame(['approved', 22], [$profile->fresh()->status, $profile->fresh()->pref_age_min]);
        $this->post($edit, $this->input(['more' => [$image(), $image(), $image()]]))->assertSessionHasErrors('more');
        $gone = $profile->photos()[$keys[1]];
        $this->post($edit, $this->input(['remove_more' => [$keys[1]]]))->assertSessionHasNoErrors();
        $this->assertSame('pending', $profile->fresh()->status);
        $this->assertSame([$keys[0], $keys[2]], array_keys($profile->fresh()->photos()));
        Storage::disk('local')->assertMissing($gone);
        $this->post("/account/matrimonial/{$profile->id}/change", ['action' => 'delete']);
        $this->assertSame([], Storage::disk('local')->allFiles('match'));

        foreach ([['pref_age_min' => 30, 'pref_age_max' => 25], ['pref_height_min' => 170, 'pref_height_max' => 160]] as $bad) {
            $this->post('/account/matrimonial/new', $this->input($bad))->assertSessionHasErrors(array_key_last($bad));
        }
        $this->post('/account/matrimonial/new', $this->input(['siblings' => 'brother 9829012399']))->assertSessionHasErrors('siblings');
    }

    public function test_interest_message_and_settled_match(): void
    {
        $bride = $this->profile($this->asha);
        $groom = $this->profile($this->ravi, ['first_name' => 'Aman', 'gender' => 'male']);
        $this->as($this->ravi)->post("/account/matrimonial/{$bride->id}/interest", ['from' => $groom->id, 'message' => 'Call 9829012399'])->assertSessionHasErrors('message');
        $this->assertSame(0, MatchInterest::count());
        $this->post("/account/matrimonial/{$bride->id}/interest", ['from' => $groom->id, 'message' => 'We liked <b>this</b>']);
        $this->as($this->asha)->get('/account/matrimonial/mine')->assertSee('We liked <b>this</b>');

        $this->post("/account/matrimonial/{$bride->id}/change", ['action' => 'settled'])->assertSessionHas('success');
        $this->assertSame(['settled', 0], [$bride->fresh()->status, MatchInterest::count()]);
        $this->as($this->ravi)->get("/account/matrimonial/{$bride->id}")->assertNotFound();
        $this->as($this->asha)->post("/account/matrimonial/{$bride->id}/change", ['action' => 'resume']);
        $this->assertSame('approved', $bride->fresh()->status);
        $bride->forceFill(['status' => 'declined'])->save();
        $this->post("/account/matrimonial/{$bride->id}/change", ['action' => 'settled']);
        $this->post("/account/matrimonial/{$bride->id}/change", ['action' => 'resume']);
        $this->assertSame('declined', $bride->fresh()->status, 'Settling must not skip the approval.');
    }

    public function test_biodata_is_for_the_family_and_connected_families(): void
    {
        $bride = $this->profile($this->asha, ['rashi' => 'mesh', 'about' => 'Likes music']);
        $groom = $this->profile($this->ravi, ['first_name' => 'Aman', 'gender' => 'male']);
        $url = "/account/matrimonial/{$bride->id}/biodata";
        $this->as($this->asha);
        foreach (['', '?contact=1&photo=1', '?lang=en'] as $query) {
            $this->get($url.$query)->assertOk()->assertHeader('Content-Type', 'application/pdf');
        }
        $this->as($this->ravi)->get($url)->assertNotFound();
        $interest = MatchInterest::create(['from_id' => $groom->id, 'to_id' => $bride->id]);
        $this->get($url)->assertNotFound();
        $interest->update(['status' => 'accepted']);
        $this->get($url)->assertOk();

        // Own birth date and mobile number together are the login after a reset.
        $seen = [];
        View::composer('pdf.biodata', function ($view) use (&$seen) {
            $seen[] = json_encode($view->getData()['private'], JSON_UNESCAPED_UNICODE);
        });
        $self = $this->profile($this->asha, ['first_name' => 'Asha', 'dob' => '1980-03-05', 'relation' => 'self']);
        $this->as($this->asha);
        $this->get("/account/matrimonial/{$self->id}/biodata?contact=1&lang=en");
        $this->get("/account/matrimonial/{$self->id}/biodata?lang=en");
        $this->assertStringContainsString('9222222222', $seen[0]);
        $this->assertStringNotContainsString('1980', $seen[0]);
        $this->assertStringContainsString('1980', $seen[1]);
        $this->assertStringNotContainsString('9222222222', $seen[1]);
    }

    public function test_weekly_suggestions_count_only_new_fitting_profiles(): void
    {
        Queue::fake();
        $this->ravi->update(['email' => 'ravi@example.com']);
        $this->ravi->forceFill(['email_verified_at' => now()])->save();
        $this->profile($this->ravi, ['first_name' => 'Aman', 'gender' => 'male', 'gotra' => 'kashyap', 'pref_diet' => 'veg']);
        $this->profile($this->asha, ['diet' => 'nonveg']);
        $old = $this->profile($this->asha, ['diet' => 'veg', 'reviewed_at' => now()->subDays(20)]);
        $this->artisan('members:match-suggestions')->assertSuccessful();
        Queue::assertNothingPushed();

        $old->forceFill(['reviewed_at' => now()])->save();
        config(['samaj.features.matrimonial' => false]);
        $this->artisan('members:match-suggestions');
        Queue::assertNothingPushed();
        config(['samaj.features.matrimonial' => true]);
        $this->artisan('members:match-suggestions');
        Queue::assertPushed(SendMemberAlert::class, 1);
    }

    public function test_english_pages_have_no_hindi_left(): void
    {
        $full = ['height' => 163, 'education_level' => 4, 'work_type' => 'private', 'diet' => 'veg', 'habits' => 'no', 'rashi' => 'mesh', 'nakshatra' => 'ashwini', 'manglik' => 'no', 'native_place' => 'Pali', 'siblings' => 'One',
            'father_occupation' => 'Trade', 'mother_occupation' => 'Home', 'pref_age_min' => 20, 'pref_height_max' => 180, 'pref_education' => 3, 'pref_marital' => 'unmarried', 'pref_manglik' => 'no', 'pref_diet' => 'veg', 'pref_city' => 'Pali'];
        $bride = $this->profile($this->asha, $full);
        $groom = $this->profile($this->ravi, ['first_name' => 'Aman', 'gender' => 'male']);
        $unpaid = $this->member('Unpaid', '9333333333', false);
        $check = function (string $path) {
            $html = $this->get("$path?lang=en")->assertOk()->getContent();
            $this->assertSame(0, preg_match('/.{0,80}[\x{0900}-\x{097F}]+.{0,80}/u', str_replace('हिन्दी', '', $html), $left), $path.': '.($left[0] ?? ''));
        };
        $this->as($this->ravi);
        foreach (['?list=saved&lang=en&x=', '', '/mine', '/new', "/{$bride->id}", "/{$groom->id}", "/{$groom->id}/edit"] as $page) {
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
