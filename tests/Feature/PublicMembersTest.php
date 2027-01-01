<?php

namespace Tests\Feature;

use App\Models\Member;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicMembersTest extends TestCase
{
    use RefreshDatabase;

    public function test_visitors_see_limited_details_and_return_to_the_profile_after_login(): void
    {
        $asha = $this->member('Asha', '9222222222', ['father_name' => 'Hariram', 'residential_address' => 'Temple Street', 'occupation' => 'Teacher', 'email' => 'asha@example.com', 'blood_group' => 'AB-', 'show_contact' => true, 'show_blood' => true,
            'other_members' => [['full_name' => 'Uma Test', 'relation' => 'spouse']]]);
        $this->member('Ravi', '9111111111');

        foreach (['/members-details', "/members-detail/{$asha->id}"] as $page) {
            $html = $this->get("$page?lang=en")->assertOk()->assertSee('Asha Test')->assertSee('Teacher')->assertSee('Full details are for members of the Samaj only')->assertSee('/register')
                ->assertDontSee('Hariram')->assertDontSee('Temple Street')->assertDontSee('Uma Test')->assertDontSee('5 March')->assertDontSee('9222222222')->assertDontSee('asha@example.com')->assertDontSee('AB-')->assertDontSee($asha->member_no)->getContent();
            $this->assertSame(0, preg_match('/[\x{0900}-\x{097F}]/u', str_replace('हिन्दी', '', $html)));
        }

        $this->get("/members-detail/{$asha->id}")->assertSee(url("/account/members/{$asha->id}"));
        $this->get("/account/members/{$asha->id}")->assertRedirect('/login');
        $this->post('/login', ['mobile' => '9111111111', 'password' => 'new secret 1'])->assertRedirect("/account/members/{$asha->id}");
        $this->get("/account/members/{$asha->id}")->assertSee('Temple Street')->assertSee('Uma Test');
        $this->get("/members-detail/{$asha->id}?lang=en")->assertSee('View full details')->assertDontSee('Temple Street');
    }

    public function test_members_waiting_for_approval_are_told_to_wait(): void
    {
        $asha = $this->member('Asha', '9222222222', ['residential_address' => 'Temple Street']);
        $this->member('New', '9333333333', ['is_active' => false]);
        $this->post('/login', ['mobile' => '9333333333', 'password' => 'new secret 1']);
        $this->get("/members-detail/{$asha->id}?lang=en")->assertSee('once the committee approves your application')->assertDontSee('View full details')->assertDontSee('Temple Street');
    }

    private function member(string $name, string $mobile, array $with = []): Member
    {
        return Member::create($with + ['first_name' => $name, 'last_name' => 'Test', 'dob' => '1980-03-05', 'mobile' => $mobile, 'gotra' => 'garg', 'password' => 'new secret 1', 'is_active' => true])->refresh();
    }
}
