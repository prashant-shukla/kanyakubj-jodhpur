<?php

namespace Tests\Feature;

use App\Livewire\MemberForm;
use App\Models\Achiever;
use App\Models\CommitteeMember;
use App\Models\ContactUs;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Gallery;
use App\Models\Member;
use App\Models\Quote;
use App\Models\Tenure;
use App\Models\Tribute;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;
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
            '/tribute', '/contact', '/download', '/register', '/registration-success', '/festivals',
            '/terms', '/privacy', '/refund',
        ]);
    }

    #[DataProvider('pages')]
    public function test_page_works_with_an_empty_database(string $path): void
    {
        $this->get($path)->assertOk();
    }

    #[DataProvider('pages')]
    public function test_english_page_has_no_hindi_left(string $path): void
    {
        $html = $this->get("$path?lang=en")->assertOk()->assertSee('<html lang="en">', false)->getContent();
        $text = str_replace('हिन्दी', '', $html); // the link back to Hindi

        $this->assertSame(0, preg_match('/.{0,80}[\x{0900}-\x{097F}]+.{0,80}/u', $text, $left), $left[0] ?? '');
    }

    public function test_policies_are_linked_and_follow_the_settings(): void
    {
        foreach (['/', '/register', '/refund'] as $path) {
            $this->get($path)->assertSee(url('terms').'"', false)->assertSee(url('privacy').'"', false);
        }
        $this->get('/refund?lang=en')->assertSee('Membership fees are non-refundable');
        $this->get('/refund?lang=hi')->assertSee('सदस्यता शुल्क वापस नहीं किया जाता');
        $this->get('/terms?lang=en')->assertSee('₹5,100')->assertSee('Matrimonial section')->assertSee('Business directory');

        config(['samaj.features' => ['business' => false, 'matrimonial' => false]]);
        $this->get('/terms?lang=en')->assertDontSee('Matrimonial section')->assertDontSee('Business directory');
        $this->get('/privacy?lang=en')->assertDontSee('Matrimonial profiles')->assertDontSee('Business listings');
    }

    public function test_language_choice_is_remembered(): void
    {
        $this->get('/')->assertSee('<html lang="hi">', false);
        $this->get('/?lang=xx')->assertSee('<html lang="hi">', false)->assertCookieMissing('site_lang');
        $this->get('/?lang[]=en')->assertOk();
        $this->get('/?lang=en')->assertCookie('site_lang', 'en');
        $this->withCookie('site_lang', 'en')->get('/contact')->assertSee('Send a message');
        $this->withCookie('site_lang', 'en')->get('/contact?lang=hi')->assertSee('संदेश भेजें')->assertCookie('site_lang', 'hi');
    }

    public function test_text_size_buttons_are_labelled(): void
    {
        $this->get('/')->assertSee('aria-label="अक्षर बड़े करें"', false);
        $this->get('/?lang=en')->assertSee('aria-label="Make text smaller"', false)->assertSee('aria-label="Make text larger"', false);
    }

    public function test_english_form_messages(): void
    {
        $this->withCookie('site_lang', 'en')->post('/events', ['mobile' => '12'])
            ->assertSessionHasErrors(['full_name' => 'The full name field is required.', 'mobile' => 'Enter a 10-digit mobile number.']);
        $this->withCookie('site_lang', 'en')->post('/contact', ['fullname' => 'Asha', 'email' => 'a@example.com', 'subject' => 'Hi', 'message' => 'Hello'])
            ->assertSessionHas('success', 'We have received your message and will contact you soon.');
    }

    public function test_english_tithi_and_times(): void
    {
        $this->travelTo('2026-12-29 14:00:00');

        $this->get('/?lang=en')->assertSee('Pausha Krishna Saptami')->assertSee('Until 30 December, 12:37 PM, then Ashtami')
            ->assertSee('3 January: <b>Saphala Ekadashi</b>', false);
        $this->get('/festivals?lang=en')->assertSeeInOrder(['In 5 days', 'Saphala Ekadashi', 'Makar Sankranti', 'Diwali']);
    }

    public function test_members_page_shows_the_tenure_title_without_the_term_label(): void
    {
        $tenure = Tenure::create(['title' => 'संस्थापक', 'status' => true]);
        CommitteeMember::create(['name' => 'Asha', 'position' => 'सदस्य', 'tenure_id' => $tenure->id, 'order_number' => 1]);

        $this->get('/members')->assertOk()
            ->assertSee('<h2>संस्थापक</h2>', false)
            ->assertDontSee('कार्यकाल संस्थापक')
            ->assertSee('people-rect', false)
            ->assertSee('Asha (सदस्य)');
    }

    public function test_members_page_opens_photos_in_the_gallery_lightbox(): void
    {
        $tenure = Tenure::create(['title' => '2024-2028', 'status' => true]);
        CommitteeMember::create(['name' => 'श्री रवि', 'position' => 'अध्यक्ष', 'mobile' => '9414158454', 'image' => 'committee/ravi.jpg', 'tenure_id' => $tenure->id, 'order_number' => 1]);

        $this->get('/members')->assertOk()
            ->assertSee('श्री रवि (अध्यक्ष)')
            ->assertSee('9414158454')
            ->assertSee('data-lightbox', false)
            ->assertSee('id="lightbox"', false);
    }

    public function test_event_dates_and_times_appear_only_when_filled(): void
    {
        // Keeps the event upcoming, whatever today's date is.
        $this->travelTo('2026-12-30 09:00:00');

        Event::create(['title' => 'बिना तिथि', 'venue' => 'सभागार']);
        Event::create(['title' => 'पूरी तिथि', 'venue' => 'मंदिर', 'start_date' => '2026-12-31', 'end_date' => '2026-12-31', 'start_time' => '10:00', 'end_time' => '12:00']);

        $html = $this->get('/events')->assertOk()->assertSee('बिना तिथि')->assertSee('पूरी तिथि')->getContent();

        $this->assertStringContainsString('10:00 AM', $html);
        $this->assertDoesNotMatchRegularExpression('/बिना तिथि[\s\S]{0,400}heroicon-o-clock/', $html);
    }

    public function test_admin_choice_decides_past_or_upcoming_before_dates_do(): void
    {
        $this->travelTo('2026-12-30 09:00:00');
        $make = fn (string $title, array $with = []) => Event::create(['title' => $title, 'venue' => 'सभागार', ...$with]);
        $make('no dates');
        $make('no dates, past', ['show_as' => 'past']);
        $make('started yesterday', ['start_date' => '2026-12-29']);
        $make('still running', ['start_date' => '2026-12-29', 'end_date' => '2026-12-30']);
        $make('old, kept upcoming', ['start_date' => '2026-01-01', 'end_date' => '2026-01-02', 'show_as' => 'upcoming']);

        $this->assertEqualsCanonicalizing(['no dates', 'still running', 'old, kept upcoming'], Event::upcoming()->pluck('title')->all());
        $this->assertEqualsCanonicalizing(['no dates, past', 'started yesterday'], Event::past()->pluck('title')->all());
        foreach (Event::all() as $event) {
            $this->assertSame(Event::past()->whereKey($event->id)->exists(), $event->isPast(), $event->title);
        }
        $this->get('/events')->assertOk()->assertSee('no dates, past');
    }

    public function test_home_shows_approved_achievers_and_album_photos_but_no_events_committee_or_tributes(): void
    {
        $event = Event::create(['title' => 'नया शिविर', 'venue' => 'मंदिर']);
        Gallery::create(['event_id' => $event->id, 'images' => ['camp.jpg', 'b.jpg', 'third.jpg']]);
        $tenure = Tenure::create(['title' => 'पदाधिकारी (2020-2021)', 'status' => true]);
        CommitteeMember::create(['name' => 'Officer', 'position' => 'अध्यक्ष', 'tenure_id' => $tenure->id, 'order_number' => 1]);
        Tribute::create(['name' => 'Remembered', 'd_o_d' => '2024-02-01', 'description' => 'x', 'is_approved' => true]);
        foreach ([true, false] as $approved) {
            Achiever::create(['name' => $approved ? 'Shown A' : 'Hidden A', 'field' => 'खेल', 'year' => 2024, 'description' => 'x', 'image' => 'a.jpg', 'is_approved' => $approved]);
        }

        $this->get('/')->assertOk()
            ->assertSee('storage/camp.jpg', false)->assertDontSee('third.jpg')
            ->assertSee('Shown A')->assertDontSee('Hidden A')
            ->assertDontSee('नया शिविर')->assertDontSee('Officer')->assertDontSee('Remembered');
    }

    public function test_donation_shows_the_upi_code_with_matching_id_and_link(): void
    {
        $id = config('samaj.upi.id');
        parse_str(parse_url(config('samaj.upi.link'), PHP_URL_QUERY), $link);

        $this->assertSame(['mc' => '8661', 'pa' => $id, 'pn' => 'KANYAKUBJ BRAHMAN SAMAJ JODHPUR'], $link);
        $this->assertFileExists(public_path('theme_1/img/upi-qr.svg'));
        $this->get('/')->assertSee('theme_1/img/upi-qr.svg', false)->assertSee($id)->assertSee('href="upi://pay?', false);
    }

    public function test_quote_of_the_day_is_clean_and_stays_the_same_all_day(): void
    {
        Quote::create(['quote' => "पहला विचार।\"  \n(अर्थ: पहला अर्थ।)", 'author' => 'क']);
        Quote::create(['quote' => 'दूसरा विचार।', 'author' => 'ख']);
        $this->assertSame(['पहला विचार।', 'पहला अर्थ।'], Quote::first()->parts());

        $shown = function (string $time) {
            $this->travelTo(Carbon::parse($time, 'Asia/Kolkata'));
            preg_match('/<blockquote>(.*?)<\/blockquote>/', $this->get('/')->getContent(), $match);

            return $match[1];
        };
        $this->assertSame($shown('2026-12-30 00:05'), $shown('2026-12-30 23:55'));
        $this->assertNotSame($shown('2026-12-30 12:00'), $shown('2026-12-31 12:00'));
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
        Route::get('/_ip', fn () => request()->ip());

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

    public function test_achiever_is_listed_only_after_approval(): void
    {
        Storage::fake('public');

        $this->post('/achievers', [
            'name' => 'Asha Test', 'field' => 'Education', 'year' => '2024', 'description' => 'Topped the district.',
            'image' => UploadedFile::fake()->image('p.jpg'), 'is_approved' => '1',
        ])->assertRedirect('/achievers');

        Storage::disk('public')->assertExists(Achiever::sole()->image);
        $this->assertFalse(Achiever::sole()->is_approved);
        $this->get('/achievers?year=2024')->assertOk()->assertDontSee('Asha Test');
        $this->get('/achievers')->assertOk()->assertDontSee('Asha Test')->assertSee('उपलब्धि प्रस्तुत करें');

        Achiever::sole()->update(['is_approved' => true]);
        $this->get('/achievers?year=2024')->assertOk()
            ->assertSee('Asha Test (Education)')
            ->assertSee('people-office', false)
            ->assertSee('data-lightbox', false)
            ->assertSee('id="lightbox"', false);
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
        $this->get('/tribute?year=2024')->assertOk()
            ->assertSee('Shri Test')
            ->assertSee('people-office', false)
            ->assertSee('data-lightbox', false)
            ->assertSee('id="lightbox"', false);
    }

    public function test_tribute_shows_both_dates_and_year_links(): void
    {
        Tribute::create(['name' => 'Both Dates', 'd_o_b' => '1940-01-05', 'd_o_d' => '2024-02-01', 'description' => 'x', 'is_approved' => true]);
        Tribute::create(['name' => 'One Date', 'd_o_d' => '2023-03-02', 'description' => 'x', 'is_approved' => true]);

        $this->get('/tribute?year=2024&lang=en')->assertOk()
            ->assertSee('<p class="dates">5 January 1940 – 1 February 2024</p>', false)
            ->assertSee('tribute?year=2023"', false)
            ->assertSee('year=2024" aria-current="page"', false)
            ->assertDontSee('<select', false);
        $this->get('/tribute?year=2023&lang=en')->assertSee('<p class="dates">2 March 2023</p>', false);
    }

    public function test_members_tenure_links_open_the_right_tenure(): void
    {
        Tenure::create(['title' => 'पदाधिकारी (2023-2024)', 'status' => true]);
        Tenure::create(['title' => 'संस्थापक', 'status' => true]);

        $html = $this->get('/members')->assertOk()->assertDontSee('<select', false)->getContent();
        preg_match('/href="([^"]*members\?tenure=[^"]*2023[^"]*)"/', $html, $link);
        $this->get(html_entity_decode($link[1]))->assertSee('<h2>पदाधिकारी (2023-2024)</h2>', false);
    }

    public function test_gallery_tabs_open_events_whose_title_ends_with_a_space(): void
    {
        foreach (['आगरा' => '2026-02-01', 'पाली ' => '2026-01-01'] as $title => $date) {
            $event = Event::create(['title' => $title, 'venue' => 'सभागार', 'start_date' => $date]);
            Gallery::create(['event_id' => $event->id, 'images' => ['a.jpg']]);
        }

        $this->get('/gallery')->assertOk()->assertSee('<h2>आगरा</h2>', false)->assertSee('data-swap', false)->assertDontSee('<select', false);
        $this->get('/gallery?'.http_build_query(['event' => 'पाली ']))->assertOk()->assertSee('<h2>पाली </h2>', false);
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

    public function test_home_shows_the_tithi_and_moon_times(): void
    {
        $this->travelTo('2026-12-29 14:00:00');

        $this->get('/')->assertOk()
            ->assertSee('पौष कृष्ण सप्तमी')
            ->assertSee('30 दिसम्बर, 12:37 दोपहर तक, फिर अष्टमी')
            ->assertSee('विक्रम संवत 2083')
            ->assertSeeInOrder(['चंद्रोदय', '11:46 रात्रि', 'चंद्रास्त, 30 दिसम्बर', '11:57 प्रातः']);
    }

    public function test_home_shows_daytime_timings(): void
    {
        $this->travelTo('2026-12-29 06:00:00'); // Tuesday: Rahu Kaal is the seventh eighth of the day
        $this->get('/')->assertSeeInOrder(['विक्रम संवत 2083', 'दिनमान', '10 घंटे', 'अभिजित मुहूर्त', 'दोपहर', 'राहु काल', '3:18 दोपहर – 4:37 सायं']);

        $this->travelTo('2026-12-30 06:00:00');
        $this->get('/')->assertSee('बुधवार को नहीं');
    }

    public function test_festival_page_lists_and_filters(): void
    {
        $this->travelTo('2026-12-29 14:00:00');

        $this->get('/festivals')->assertOk()
            ->assertSeeInOrder(['5 दिन बाद', 'सफला एकादशी', 'मकर संक्रांति', 'महाशिवरात्रि', 'दीपावली']);
        $this->get('/festivals?type=festival')->assertOk()->assertSee('राम नवमी')->assertDontSee('प्रदोष व्रत');
        $this->get('/festivals?type=vrat')->assertOk()->assertSee('निर्जला एकादशी')->assertDontSee('राम नवमी');
        $this->get('/festivals?type[]=x')->assertOk();
        $this->get('/')->assertSee('3 जनवरी: <b>सफला एकादशी</b>', false);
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
