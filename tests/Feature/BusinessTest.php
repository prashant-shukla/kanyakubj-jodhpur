<?php

namespace Tests\Feature;

use App\Filament\Resources\BusinessResource\Pages\ListBusinesses;
use App\Mail\MemberAlertMail;
use App\Models\Business;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class BusinessTest extends TestCase
{
    use RefreshDatabase;

    private Member $asha;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Mail::fake();
        $this->asha = $this->member('Asha', '9222222222');
    }

    public function test_only_paid_members_can_list_a_business(): void
    {
        $this->get('/account/business')->assertRedirect('/login');
        $this->as($this->member('Unpaid', '9333333333', false))->get('/account/business?lang=en')->assertOk()->assertSee('This section is for paid members');
        $this->get('/account/business/new')->assertRedirect('/account/business');
        $this->post('/account/business/new', $this->input())->assertRedirect('/account/business');
        $this->assertSame(0, Business::count());
    }

    public function test_a_listing_goes_online_only_after_approval(): void
    {
        $this->as($this->asha)->post('/account/business/new', $this->input(['photo' => UploadedFile::fake()->image('shop.png', 1600, 800), 'website' => 'example.com', 'status' => 'approved']))
            ->assertSessionHasNoErrors()->assertRedirect('/account/business');
        $business = Business::sole();
        $this->assertSame(['pending', $this->asha->id, 'https://example.com'], [$business->status, $business->member_id, $business->website]);
        $this->get("/business/{$business->id}")->assertOk();
        $this->get("/business-photo/{$business->id}")->assertOk();

        $this->visitor();
        $this->get('/business')->assertOk()->assertDontSee('Asha Sweets');
        $this->get("/business/{$business->id}")->assertNotFound();
        $this->get("/business-photo/{$business->id}")->assertNotFound();

        $this->actingAs(User::factory()->create());
        $page = Livewire::test(ListBusinesses::class)->assertCanSeeTableRecords([$business])->mountTableAction('approve', $business)->assertSee('0291-2345678');
        Business::find($business->id)->update(['about' => 'Something else']);
        $page->callMountedTableAction()->assertNotified('Nothing was changed');
        $this->assertSame('pending', $business->fresh()->status);
        Livewire::test(ListBusinesses::class)->callTableAction('approve', $business->fresh())->assertNotified('Business approved');
        Mail::assertSent(MemberAlertMail::class, fn (MemberAlertMail $mail) => $mail->hasTo('asha@example.com') && str_ends_with($mail->link, "/business/{$business->id}"));

        $this->visitor();
        $this->get('/business')->assertSee('Asha Sweets');
        $this->get("/business/{$business->id}")->assertOk()->assertSee('0291-2345678')->assertSee('Asha Test')->assertDontSee('9222222222')->assertDontSee('asha@example.com');
        $this->get("/business-photo/{$business->id}")->assertOk();
        $this->get("/members-detail/{$this->asha->id}")->assertSee('Asha Sweets');

        // A change is read again before it is shown.
        $this->as($this->asha)->post("/account/business/{$business->id}/edit", $this->input(['about' => 'Something else', 'website' => 'https://example.com']));
        $this->assertSame('approved', $business->fresh()->status, 'Saving without a change keeps the approval.');
        $this->post("/account/business/{$business->id}/edit", $this->input(['name' => 'New name']));
        $this->assertSame('pending', $business->fresh()->status);
        $this->post("/account/business/{$business->id}/change", ['action' => 'resume']);
        $this->assertSame('pending', $business->fresh()->status);

        $photo = $business->fresh()->photo;
        $this->post("/account/business/{$business->id}/change", ['action' => 'delete']);
        Storage::disk('local')->assertMissing($photo);
        $this->assertSame(0, Business::count());
    }

    public function test_listings_follow_the_membership_and_the_owners_choice(): void
    {
        $business = $this->business($this->asha);
        $this->get('/business')->assertSee('Asha Sweets');

        $this->asha->update(['membership_plan' => 'annual', 'membership_until' => now()->subDays(2)->toDateString()]);
        $this->get('/business')->assertDontSee('Asha Sweets');
        $this->get("/business/{$business->id}")->assertNotFound();
        $this->as($this->asha)->get('/account/business?lang=en')->assertSee('not shown in the directory');
        $this->get("/account/business/{$business->id}/edit")->assertRedirect('/account/business');

        $this->asha->update(['membership_plan' => 'lifetime']);
        $this->post("/account/business/{$business->id}/change", ['action' => 'pause']);
        $this->visitor();
        $this->get('/business')->assertDontSee('Asha Sweets');
        $this->as($this->asha)->post("/account/business/{$business->id}/change", ['action' => 'resume']);
        $this->visitor();
        $this->get('/business')->assertSee('Asha Sweets');

        $this->asha->delete();
        $this->assertSame(0, Business::count());
    }

    public function test_members_cannot_touch_each_others_listings_and_have_a_limit(): void
    {
        $business = $this->business($this->asha);
        $ravi = $this->member('Ravi', '9111111111');
        $this->as($ravi)->get("/account/business/{$business->id}/edit")->assertNotFound();
        $this->post("/account/business/{$business->id}/edit", $this->input())->assertNotFound();
        $this->post("/account/business/{$business->id}/change", ['action' => 'delete'])->assertNotFound();

        foreach (range(1, 4) as $ignored) {
            $this->post('/account/business/new', $this->input());
        }
        $this->assertSame(Business::LIMIT, $ravi->businesses()->count());
    }

    public function test_bad_input_is_refused(): void
    {
        $this->as($this->asha);
        foreach ([
            'website' => 'javascript:alert(1)', 'phone' => 'call me', 'whatsapp' => '12345', 'category' => 'nothing', 'email' => 'no', 'consent' => null,
            'photo' => UploadedFile::fake()->create('x.jpg', 10, 'image/jpeg'),
        ] as $field => $value) {
            $this->post('/account/business/new', $this->input([$field => $value]))->assertSessionHasErrors($field);
        }
        $this->assertSame(0, Business::count());
    }

    public function test_search_and_category(): void
    {
        $this->business($this->asha);
        $this->business($this->asha, ['name' => 'Legal Help', 'category' => 'legal', 'about' => 'Court work', 'city' => 'Pali']);
        $this->get('/business?q=Pali')->assertSee('Legal Help')->assertDontSee('Asha Sweets');
        $this->get('/business?category=food')->assertSee('Asha Sweets')->assertDontSee('Legal Help');
        $this->get('/business?q=Pali&category=food')->assertDontSee('Asha Sweets')->assertDontSee('Legal Help');
        $this->get('/business?q[]=x&category[]=y')->assertOk();
    }

    public function test_english_pages_have_no_hindi_left(): void
    {
        $business = $this->business($this->asha, ['whatsapp' => '9444444444', 'email' => 'shop@example.com', 'website' => 'https://example.com', 'address' => 'Main Road', 'hours' => '10 to 6']);
        $check = function (string $path) {
            $html = str_replace('हिन्दी', '', $this->get("$path?lang=en")->assertOk()->getContent());
            $this->assertSame(0, preg_match('/.{0,80}[\x{0900}-\x{097F}]+.{0,80}/u', $html, $left), $path.': '.($left[0] ?? ''));
        };
        $check('/business');
        $check("/business/{$business->id}");
        $this->as($this->asha);
        foreach (['approved', 'pending', 'declined', 'paused'] as $status) {
            $business->forceFill(['status' => $status])->save();
            $check('/account/business');
            $check("/business/{$business->id}");
        }
        foreach (['/account/business/new', "/account/business/{$business->id}/edit", '/account/membership'] as $page) {
            $check($page);
        }
    }

    private function input(array $with = []): array
    {
        return array_filter($with + ['name' => 'Asha Sweets', 'category' => 'food', 'about' => 'Fresh sweets', 'city' => 'Jodhpur', 'phone' => '0291-2345678', 'consent' => '1'], fn ($value) => $value !== null);
    }

    private function business(Member $owner, array $with = []): Business
    {
        $business = new Business;
        $business->forceFill($with + ['status' => 'approved', 'reviewed_at' => now(), 'member_id' => $owner->id] + collect($this->input())->except('consent')->all())->save();

        return $business->refresh();
    }

    private function visitor(): void
    {
        $this->app['auth']->forgetGuards();
        $this->flushSession();
    }

    private function as(Member $member): static
    {
        $this->visitor();
        $this->post('/login', ['mobile' => $member->mobile, 'password' => 'new secret 1'])->assertRedirect('/account');

        return $this;
    }

    private function member(string $name, string $mobile, bool $paid = true): Member
    {
        $member = Member::create(['first_name' => $name, 'last_name' => 'Test', 'dob' => '1980-03-05', 'mobile' => $mobile, 'gotra' => 'garg', 'password' => 'new secret 1', 'is_active' => true, 'membership_plan' => $paid ? 'lifetime' : null, 'email' => strtolower($name).'@example.com']);
        $member->forceFill(['email_verified_at' => now()])->save();

        return $member->refresh();
    }
}
