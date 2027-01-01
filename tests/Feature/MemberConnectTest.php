<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Models\MemberLink;
use App\Models\MemberMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MemberConnectTest extends TestCase
{
    use RefreshDatabase;

    private Member $ravi;

    private Member $asha;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ravi = $this->member('Ravi', '9111111111');
        $this->asha = $this->member('Asha', '9222222222');
    }

    public function test_messages_are_private_and_marked_as_read(): void
    {
        $this->as($this->ravi)->post("/account/messages/{$this->asha->id}", ['body' => '<b>Namaste</b>'])->assertRedirect("/account/messages/{$this->asha->id}#end");
        $this->post("/account/messages/{$this->asha->id}", ['body' => '   '])->assertSessionHasErrors('body');
        $this->assertSame(1, MemberMessage::count());

        $this->assertSame(1, $this->asha->waitingCount());
        $this->as($this->asha)->get('/account/messages')->assertOk()->assertSee('Ravi Test')->assertSee('Namaste');
        $this->get("/account/messages/{$this->ravi->id}")->assertOk()->assertSee('&lt;b&gt;Namaste&lt;/b&gt;', false);
        $this->assertSame(0, $this->asha->waitingCount());

        $other = $this->member('Other', '9333333333');
        $this->as($other)->get('/account/messages')->assertOk()->assertDontSee('Namaste');
        $this->get("/account/messages/{$this->ravi->id}")->assertOk()->assertDontSee('Namaste');
    }

    public function test_a_number_is_shown_only_to_the_member_whose_request_was_accepted(): void
    {
        $other = $this->member('Other', '9333333333');
        $this->as($this->ravi)->post("/account/members/{$this->asha->id}/number");
        $link = MemberLink::sole();
        $this->get("/account/members/{$this->asha->id}")->assertDontSee('9222222222');
        $this->get('/account/members')->assertDontSee('9222222222');

        // Only the owner of the number can answer.
        $this->post("/account/number-requests/{$link->id}", ['answer' => 'yes'])->assertNotFound();
        $this->as($other)->post("/account/number-requests/{$link->id}", ['answer' => 'yes'])->assertNotFound();
        $this->as($this->asha)->get('/account/messages')->assertSee('Ravi Test');
        $this->post("/account/number-requests/{$link->id}", ['answer' => 'yes'])->assertRedirect('/account/messages');

        $this->as($this->ravi)->get("/account/members/{$this->asha->id}")->assertSee('9222222222');
        $this->get('/account/members')->assertSee('tel:+919222222222', false);
        $this->get("/account/members/{$this->asha->id}/contact")->assertOk();
        $this->as($other)->get("/account/members/{$this->asha->id}")->assertDontSee('9222222222');
        $this->get('/account/members')->assertDontSee('9222222222');
        $this->get("/account/members/{$this->asha->id}/contact")->assertNotFound();

        $this->as($this->asha)->post("/account/number-requests/{$link->id}", ['answer' => 'no']);
        $this->as($this->ravi)->get("/account/members/{$this->asha->id}")->assertDontSee('9222222222');

        // A refusal stays quiet and cannot be asked again straight away.
        $this->post("/account/members/{$this->asha->id}/number");
        $this->assertSame('declined', $link->fresh()->status);
        $this->travel(31)->days();
        $this->post("/account/members/{$this->asha->id}/number");
        $this->assertSame('pending', $link->fresh()->status);
    }

    public function test_following_filters_the_list_and_can_be_undone(): void
    {
        $this->member('Other', '9333333333');
        $this->as($this->ravi)->post("/account/members/{$this->asha->id}/follow");
        $this->get('/account/members?following=1')->assertSee('Asha Test')->assertDontSee('Other Test');
        $this->as($this->asha)->get('/account/messages')->assertSee('Ravi Test');
        $this->as($this->ravi)->post("/account/members/{$this->asha->id}/follow");
        $this->assertSame(0, MemberLink::count());
        $this->post("/account/members/{$this->ravi->id}/follow")->assertNotFound();
    }

    public function test_blocking_ends_all_contact(): void
    {
        $this->as($this->ravi)->post("/account/members/{$this->asha->id}/follow");
        $this->post("/account/members/{$this->asha->id}/number");
        MemberLink::where('type', 'number')->update(['status' => 'accepted']);

        $this->as($this->asha)->post("/account/members/{$this->ravi->id}/block");
        $this->assertSame(['block'], MemberLink::pluck('type')->all());

        $this->as($this->ravi)->get("/account/members/{$this->asha->id}")->assertDontSee('9222222222');
        $this->post("/account/messages/{$this->asha->id}", ['body' => 'Hello']);
        $this->post("/account/members/{$this->asha->id}/follow");
        $this->post("/account/members/{$this->asha->id}/number");
        $this->assertSame(0, MemberMessage::count());
        $this->assertSame(1, MemberLink::count());

        // The blocked member cannot lift it; the other one can.
        $this->as($this->asha)->post("/account/members/{$this->ravi->id}/block");
        $this->as($this->ravi)->post("/account/messages/{$this->asha->id}", ['body' => 'Hello']);
        $this->assertSame(1, MemberMessage::count());
    }

    public function test_applicants_have_no_messages(): void
    {
        $new = $this->member('New', '9444444444', false);
        $this->as($new)->get('/account/messages')->assertRedirect('/account/members');
        $this->post("/account/messages/{$this->asha->id}", ['body' => 'Hello'])->assertNotFound();
        $this->post("/account/members/{$this->asha->id}/number")->assertNotFound();
        $this->as($this->asha)->get("/account/messages/{$new->id}")->assertNotFound();
    }

    public function test_english_pages_have_no_hindi_left(): void
    {
        MemberMessage::create(['from_id' => $this->asha->id, 'to_id' => $this->ravi->id, 'body' => 'Hi']);
        $third = $this->member('Third', '9333333333');
        foreach ([[$this->asha, 'pending'], [$third, 'accepted']] as [$from, $status]) {
            $from->links()->create(['other_id' => $this->ravi->id, 'type' => 'number', 'status' => $status]);
            $from->links()->create(['other_id' => $this->ravi->id, 'type' => 'follow']);
        }
        $this->ravi->links()->create(['other_id' => $third->id, 'type' => 'number', 'status' => 'accepted']);
        $this->as($this->ravi);
        foreach (['/account/messages', "/account/messages/{$this->asha->id}?wish=1", '/account/members', "/account/members/{$this->asha->id}", '/account/password', '/account/membership'] as $path) {
            $html = $this->get($path.(str_contains($path, '?') ? '&' : '?').'lang=en')->assertOk()->getContent();
            $this->assertSame(0, preg_match('/.{0,80}[\x{0900}-\x{097F}]+.{0,80}/u', str_replace('हिन्दी', '', $html), $left), $path.': '.($left[0] ?? ''));
        }
    }

    private function as(Member $member): static
    {
        $this->app['auth']->forgetGuards();
        $this->flushSession();
        $this->post('/login', ['mobile' => $member->mobile, 'password' => 'new secret 1'])->assertRedirect('/account');

        return $this;
    }

    private function member(string $name, string $mobile, bool $active = true): Member
    {
        return Member::create(['first_name' => $name, 'last_name' => 'Test', 'dob' => '1980-03-05', 'mobile' => $mobile, 'gotra' => 'garg', 'password' => 'new secret 1', 'is_active' => $active])->refresh();
    }
}
