<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class FeatureSwitchTest extends TestCase
{
    use RefreshDatabase;

    public static function switches(): array
    {
        return ['both on' => [true, true], 'no business' => [false, true], 'no matrimonial' => [true, false], 'both off' => [false, false]];
    }

    #[DataProvider('switches')]
    public function test_switched_off_parts_disappear_everywhere(bool $business, bool $matrimonial): void
    {
        config(['samaj.features' => compact('business', 'matrimonial')]);
        $member = Member::create(['first_name' => 'Asha', 'last_name' => 'Test', 'dob' => '1980-03-05', 'mobile' => '9222222222', 'gotra' => 'garg', 'password' => 'new secret 1', 'is_active' => true])->refresh();
        $shop = new Business;
        $shop->forceFill(['member_id' => $member->id, 'status' => 'approved', 'name' => 'Asha Sweets', 'category' => 'food', 'about' => 'Sweets', 'city' => 'Jodhpur', 'phone' => '0291-2345678'])->save();
        $member->update(['membership_plan' => 'lifetime']);
        $see = fn (string $path, string $text, bool $on) => $on ? $this->get($path)->assertOk()->assertSee($text, false) : $this->get($path)->assertOk()->assertDontSee($text, false);

        $see('/?lang=en', url('business').'"', $business);
        $see("/members-detail/{$member->id}", 'Asha Sweets', $business);
        foreach (['/business', "/business/{$shop->id}"] as $path) {
            $this->get($path)->assertStatus($business ? 200 : 404);
        }

        $this->post('/login', ['mobile' => '9222222222', 'password' => 'new secret 1'])->assertRedirect('/account');
        $see('/account', url('account/business').'"', $business);
        $see('/account', url('account/matrimonial').'"', $matrimonial);
        $see('/account?lang=en', 'marriage', $matrimonial);
        $this->get('/account/business')->assertStatus($business ? 200 : 404);
        $this->get('/account/matrimonial')->assertStatus($matrimonial ? 200 : 404);
        $this->post('/account/business/new')->assertStatus($business ? 302 : 404);

        // The list of benefits on the payment page
        $member->update(['membership_plan' => null]);
        $see('/account/membership?lang=en', 'Marriage profiles', $matrimonial);
        $see('/account/membership?lang=en', 'Your business in the website', $business);

        $this->actingAs(User::factory()->create());
        $see('/admin', url('admin/businesses'), $business);
        $see('/admin', url('admin/match-profiles'), $matrimonial);
        $this->get('/admin/businesses')->assertStatus($business ? 200 : 403);
        $this->get('/admin/match-profiles')->assertStatus($matrimonial ? 200 : 403);

        $this->assertSame(1, Business::count(), 'Switching off keeps the data.');
    }
}
