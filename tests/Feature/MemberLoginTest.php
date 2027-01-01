<?php

namespace Tests\Feature;

use App\Filament\Resources\MemberResource\Pages\ListMembers;
use App\Livewire\MemberForm;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class MemberLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_registering_shows_login_details_and_a_pdf_to_that_visitor_only(): void
    {
        Livewire::test(MemberForm::class)->fillForm([
            'first_name' => 'आशा', 'last_name' => 'मिश्रा', 'dob' => '1980-03-05', 'mobile' => '9000000002', 'gotra' => 'garg',
            'other_members' => [['full_name' => 'रवि', 'relation' => 'son', 'maritial_status' => 'unmarried']],
        ])->call('submit')->assertHasNoFormErrors()->assertRedirect('/registration-success');

        $member = Member::sole();
        $this->assertSame(sprintf('KKBJ-%05d', $member->id), $member->member_no);

        foreach (['hi', 'en'] as $lang) {
            $this->get("/registration-success?lang=$lang")->assertOk()->assertSee($member->member_no)->assertSee('9000000002')->assertSee('05031980');
        }
        $pdf = $this->get('/registration-success/pdf')->assertOk()->assertDownload("{$member->member_no}.pdf");
        $this->assertStringStartsWith('%PDF-', $pdf->getContent());

        $this->flushSession();
        $this->get('/registration-success')->assertOk()->assertDontSee($member->member_no);
        $this->get('/registration-success/pdf')->assertRedirect('/login');
    }

    public function test_registration_needs_a_plain_ten_digit_mobile(): void
    {
        Livewire::test(MemberForm::class)
            ->fillForm(['first_name' => 'A', 'last_name' => 'B', 'dob' => '1980-03-05', 'mobile' => '12345', 'gotra' => 'garg'])
            ->call('submit')->assertHasFormErrors(['mobile']);
    }

    public function test_first_login_must_replace_the_default_password(): void
    {
        $member = $this->member();

        $this->login('+91 91111-11111', '05/03/1980')->assertRedirect('/account');
        $this->get('/account')->assertRedirect('/account/password');
        $this->get('/account/pdf')->assertRedirect('/account/password');
        $this->get('/account/password')->assertOk();

        $this->change('05-03-1980')->assertSessionHasErrors('password');
        $this->change('9111111111')->assertSessionHasErrors('password');
        $this->change('short')->assertSessionHasErrors('password');
        $this->change('new secret 1', 'different 1')->assertSessionHasErrors('password');
        $this->change('new secret 1')->assertSessionHasNoErrors()->assertRedirect('/account');

        $this->get('/account')->assertOk()->assertSee($member->member_no);
        $this->get('/account/pdf')->assertOk()->assertDownload("{$member->member_no}.pdf");

        // From now on the current password is needed, and the date of birth no longer works.
        $this->change('another one 2')->assertSessionHasErrors('current_password');
        $this->post('/logout')->assertRedirect('/login');
        $this->get('/account')->assertRedirect('/login');
        $this->login('9111111111', '05031980')->assertSessionHasErrors('mobile');
        $this->login('9111111111', 'new secret 1')->assertRedirect('/account');
        $this->get('/account')->assertOk();
    }

    public function test_admin_reset_restores_the_date_of_birth_and_ends_open_sessions(): void
    {
        $member = $this->member(['password' => 'new secret 1']);
        $this->login('9111111111', 'new secret 1');
        $this->get('/account')->assertOk();

        $this->actingAs(User::factory()->create());
        Livewire::test(ListMembers::class)->assertSee($member->member_no)->callTableAction('resetPassword', $member)->assertNotified();
        $this->assertTrue($member->fresh()->usesDefaultPassword());

        auth('member')->forgetUser();
        $this->get('/account')->assertRedirect('/login');
        $this->login('9111111111', 'new secret 1')->assertSessionHasErrors('mobile');
        $this->login('9111111111', '05031980')->assertRedirect('/account');
        auth('member')->forgetUser();
        $this->get('/account')->assertRedirect('/account/password');
    }

    public function test_members_cannot_open_the_admin_panel(): void
    {
        $this->member();
        $this->login('9111111111', '05031980');

        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_repeated_wrong_passwords_are_blocked(): void
    {
        $this->member();
        foreach (range(1, 5) as $try) {
            $this->login('9111111111', "0101190$try")->assertSessionHasErrors('mobile');
        }

        $this->login('9111111111', '05031980')->assertSessionHasErrors('mobile');
        $this->assertGuest('member');

        $this->travel(6)->minutes();
        $this->login('9111111111', '05031980')->assertRedirect('/account');
    }

    public function test_english_member_pages_have_no_hindi_left(): void
    {
        $this->member(['password' => 'new secret 1', 'other_members' => [['full_name' => 'Ravi', 'relation' => 'son']]]);
        $check = function (string $path) {
            $text = str_replace('हिन्दी', '', $this->get("$path?lang=en")->assertOk()->getContent());
            $this->assertSame(0, preg_match('/.{0,80}[\x{0900}-\x{097F}]+.{0,80}/u', $text, $left), $left[0] ?? '');
        };
        $check('/login');
        $this->login('9111111111', 'new secret 1');
        $check('/account');
        $check('/account/password');
        $pdf = view('pdf.member', ['member' => Member::sole(), 'photo' => null])->render();
        $this->assertDoesNotMatchRegularExpression('/[\x{0900}-\x{097F}]/u', $pdf);
    }

    private function login(string $mobile, string $password)
    {
        return $this->post('/login', compact('mobile', 'password'));
    }

    private function change(string $password, ?string $again = null)
    {
        return $this->post('/account/password', ['password' => $password, 'password_confirmation' => $again ?? $password]);
    }

    private function member(array $with = []): Member
    {
        return Member::create($with + ['first_name' => 'Ravi', 'last_name' => 'Test', 'dob' => '1980-03-05', 'mobile' => '9111111111', 'gotra' => 'garg']);
    }
}
