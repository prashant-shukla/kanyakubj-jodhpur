<?php

namespace Tests\Feature;

use App\Livewire\MemberForm;
use App\Models\ContactUs;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Member;
use App\Models\Tribute;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PublicSiteTest extends TestCase
{
    use RefreshDatabase;

    public static function pages(): array
    {
        return array_map(fn ($path) => [$path], [
            '/', '/about', '/events', '/members', '/members-details', '/gallery', '/achievers',
            '/tribute', '/contact', '/download', '/register', '/registration-success',
        ]);
    }

    #[DataProvider('pages')]
    public function test_page_works_with_an_empty_database(string $path): void
    {
        $this->get($path)->assertOk();
    }

    public function test_unapproved_members_are_not_public(): void
    {
        $member = $this->member(['is_active' => false]);

        $this->get("/members-detail/{$member->id}")->assertNotFound();
        $this->get('/members-details')->assertDontSee($member->mobile);

        $member->update(['is_active' => true]);

        $this->get("/members-detail/{$member->id}")->assertOk()->assertSee('Ravi Test');
    }

    public function test_visitor_ip_is_taken_from_cloudflare_only(): void
    {
        \Illuminate\Support\Facades\Route::get('/_ip', fn () => request()->ip());

        $this->withServerVariables(['REMOTE_ADDR' => '172.64.0.1'])->get('/_ip', ['X-Forwarded-For' => '203.0.113.9'])->assertSee('203.0.113.9');
        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.7'])->get('/_ip', ['X-Forwarded-For' => '203.0.113.9'])->assertSee('198.51.100.7');
    }

    public function test_private_member_details_are_never_public(): void
    {
        $member = $this->member([
            'is_active' => true, 'occupation' => 'Teacher', 'father_name' => 'PrivateFather', 'residential_address' => 'PrivateStreet',
            'office_address' => 'PrivateOffice', 'resident_phone' => '0291111111', 'office_phone' => '0292222222', 'blood_group' => 'AB-',
            'other_members' => [['full_name' => 'PrivateChild', 'relation' => 'son', 'dob' => '2018-01-01']],
        ]);

        foreach (["/members-detail/{$member->id}", '/members-details'] as $page) {
            $response = $this->get($page)->assertOk()->assertSee('Ravi Test')->assertSee('Teacher');

            foreach (['9111111111', 'PrivateFather', 'PrivateStreet', 'PrivateOffice', '0291111111', '0292222222', 'AB-', 'PrivateChild', '1980'] as $private) {
                $response->assertDontSee($private);
            }
        }
    }

    public function test_event_registration_is_saved_against_the_event(): void
    {
        $event = $this->event();

        $this->post('/events', ['event_id' => $event->id, 'full_name' => 'Asha', 'mobile' => '9000000001', 'attending' => 'yes'])
            ->assertRedirect('/events')
            ->assertSessionHas('success');

        $this->assertTrue(EventRegistration::sole()->event->is($event));

        $this->post('/events', ['event_id' => 999, 'full_name' => '', 'mobile' => '12', 'attending' => 'maybe'])
            ->assertSessionHasErrors(['event_id', 'full_name', 'mobile', 'attending']);
    }

    public function test_contact_message_is_saved_without_any_settings(): void
    {
        $this->post('/contact', ['fullname' => 'Asha', 'email' => 'a@example.com', 'subject' => 'Hi', 'message' => '<b>hello</b>'])
            ->assertSessionHas('success');

        $this->assertSame(1, ContactUs::count());
    }

    public function test_tribute_is_listed_only_after_approval(): void
    {
        Storage::fake('public');

        $this->post('/tribute', [
            'name' => 'Shri Test', 'd_o_b' => '1940-01-01', 'd_o_d' => '2024-02-01', 'description' => 'Remembered.',
            'image' => UploadedFile::fake()->image('p.jpg'), 'is_approved' => '1',
        ])->assertRedirect('/tribute');

        Storage::disk('public')->assertExists(Tribute::sole()->image);
        $this->assertFalse(Tribute::sole()->is_approved);
        $this->get('/tribute?year=2024')->assertOk()->assertDontSee('Shri Test');
        $this->get('/tribute')->assertOk()->assertDontSee('Shri Test');

        Tribute::sole()->update(['is_approved' => true]);
        $this->get('/tribute?year=2024')->assertOk()->assertSee('Shri Test');
    }

    public function test_family_can_register_with_only_the_required_fields(): void
    {
        $form = ['first_name' => 'Asha', 'last_name' => 'Test', 'dob' => '1980-01-01', 'mobile' => '9000000002', 'gotra' => 'garg'];

        Livewire::test(MemberForm::class)->fillForm($form)->call('submit')
            ->assertHasNoFormErrors()
            ->assertRedirect('/registration-success');

        $this->assertFalse((bool) Member::sole()->is_active);

        Livewire::test(MemberForm::class)->fillForm(['mobile' => '9000000003'] + $form)->call('submit')
            ->assertHasErrors('data.first_name');
    }

    public function test_chatbot_shows_only_when_configured(): void
    {
        config(['samaj.chatbot_id' => null]);
        $this->get('/')->assertOk()->assertDontSee('getnexachat.com');

        config(['samaj.chatbot_id' => 'test-bot']);
        $this->get('/')->assertOk()->assertSee('data-bot="test-bot"', false);
        $this->get('/admin/login')->assertOk()->assertDontSee('getnexachat.com');
    }

    private function member(array $with = []): Member
    {
        return Member::create($with + ['first_name' => 'Ravi', 'last_name' => 'Test', 'dob' => '1980-01-01', 'mobile' => '9111111111', 'gotra' => 'garg']);
    }

    private function event(): Event
    {
        return Event::create(['title' => 'Milan', 'venue' => 'Hall', 'start_date' => now()->addWeek()->toDateString(), 'end_date' => now()->addWeek()->toDateString(), 'start_time' => '10:00', 'end_time' => '12:00']);
    }
}
