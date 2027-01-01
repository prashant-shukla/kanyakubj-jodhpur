<?php

namespace Tests\Feature;

use App\Filament\Pages\Settings\Settings;
use App\Filament\Resources\AchieverResource\Pages\ListAchievers;
use App\Filament\Resources\CommitteeMemberResource\Pages\CreateCommitteeMember;
use App\Filament\Resources\CommitteeMemberResource\Pages\EditCommitteeMember;
use App\Filament\Resources\EventResource\Pages\CreateEvent;
use App\Filament\Resources\EventResource\Pages\EditEvent;
use App\Filament\Resources\MemberResource\Pages\CreateMember;
use App\Filament\Resources\TenureResource\Pages\EditTenure;
use App\Models\Event;
use App\Filament\Widgets\PendingMembers;
use App\Models\Achiever;
use App\Models\CommitteeMember;
use App\Models\Member;
use App\Models\Tenure;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_sent_to_the_login_page(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_every_list_and_create_screen_opens(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/admin')->assertOk();
        $this->get(Settings::getUrl())->assertOk();

        foreach (Filament::getPanel('admin')->getResources() as $resource) {
            $this->get($resource::getUrl())->assertOk();

            if ($resource::hasPage('create')) {
                $this->get($resource::getUrl('create'))->assertOk();
            }
        }
    }

    public function test_committee_member_social_links_are_saved_and_reloaded(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create());
        $tenure = Tenure::create(['title' => '2024-2028', 'description' => 'Now', 'status' => true]);

        Livewire::test(CreateCommitteeMember::class)->fillForm([
            'image' => UploadedFile::fake()->image('p.jpg'),
            'name' => 'Asha', 'position' => 'Secretary', 'mobile' => '9414158454', 'tenure_id' => $tenure->id, 'order_number' => 1,
            'social_media_links' => ['facebook' => 'https://facebook.com/asha'],
        ])->call('create')->assertHasNoFormErrors();

        $member = CommitteeMember::sole();
        $this->assertSame('https://facebook.com/asha', $member->social_media_links['facebook']);

        Livewire::test(EditCommitteeMember::class, ['record' => $member->id])
            ->assertFormSet(['social_media_links.facebook' => 'https://facebook.com/asha']);

        $this->get('/members')->assertOk()->assertSee('https://facebook.com/asha')->assertSee('9414158454');
    }

    public function test_event_can_be_saved_without_when_fields(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(CreateEvent::class)->fillForm([
            'title' => 'Milan', 'venue' => 'Hall',
        ])->call('create')->assertHasNoFormErrors();

        $event = Event::sole();
        $this->assertNull($event->start_date);
        $this->assertNull($event->end_date);
        $this->assertNull($event->start_time);
        $this->assertNull($event->end_time);

        Livewire::test(EditEvent::class, ['record' => $event->id])
            ->fillForm(['start_date' => null, 'end_date' => null, 'start_time' => null, 'end_time' => null])
            ->call('save')
            ->assertHasNoFormErrors();
    }

    public function test_event_without_dates_can_be_moved_to_past(): void
    {
        $this->actingAs(User::factory()->create());
        $event = Event::create(['title' => 'Milan', 'venue' => 'Hall'])->refresh();

        Livewire::test(EditEvent::class, ['record' => $event->id])
            ->assertFormSet(['show_as' => 'auto'])
            ->fillForm(['show_as' => 'past'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertTrue($event->refresh()->isPast());
        $this->assertSame(['Milan'], Event::past()->pluck('title')->all());

        Livewire::test(\App\Filament\Resources\EventResource\Pages\ListEvents::class)
            ->assertSee('Past')
            ->filterTable('past')->assertCanSeeTableRecords([$event])
            ->resetTableFilters()
            ->filterTable('upcoming')->assertCanNotSeeTableRecords([$event]);
    }

    public function test_member_can_be_added_without_photo_or_blood_group_and_approved(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(CreateMember::class)->fillForm([
            'first_name' => 'Ravi', 'last_name' => 'Test', 'dob' => '1980-01-01', 'mobile' => '9000000001', 'gotra' => 'garg',
        ])->call('create')->assertHasNoFormErrors();

        Livewire::test(PendingMembers::class)->callTableAction('approve', Member::sole());

        $this->assertTrue(Member::sole()->is_active);
    }

    public function test_admin_can_approve_or_decline_an_achievement(): void
    {
        $this->actingAs(User::factory()->create());
        $pending = Achiever::create(['name' => 'Asha', 'field' => 'Education', 'year' => 2024, 'description' => 'Topped the district.', 'is_approved' => false]);
        $declined = Achiever::create(['name' => 'Ravi', 'field' => 'Sport', 'year' => 2024, 'description' => 'Won a medal.', 'is_approved' => false]);

        Livewire::test(ListAchievers::class)->callTableAction('approve', $pending);
        $this->assertTrue($pending->fresh()->is_approved);

        Livewire::test(ListAchievers::class)->callTableAction('decline', $declined);
        $this->assertNull($declined->fresh());
        $this->get('/achievers?year=2024')->assertOk()->assertSee('Asha')->assertDontSee('Ravi');
    }

    public function test_tenure_can_be_saved_without_a_description(): void
    {
        $this->actingAs(User::factory()->create());
        $tenure = Tenure::create(['title' => 'संस्थापक', 'description' => 'Founders', 'status' => true]);

        Livewire::test(EditTenure::class, ['record' => $tenure->id])
            ->fillForm(['description' => null])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertNull($tenure->fresh()->description);
    }
}
