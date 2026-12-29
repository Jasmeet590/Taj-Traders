<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class OtpAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.msg91.widget_id' => 'widget', 'services.msg91.auth_key' => 'secret']);
    }

    private function fakeOtp(string $verifiedPhone = '919888775140'): void
    {
        Http::fake([
            '*/sendOtp' => Http::response(['type' => 'success', 'message' => 'request-id']),
            '*/verifyOtp' => Http::response(['type' => 'success', 'message' => 'token']),
            '*/verifyAccessToken' => Http::response(['type' => 'success', 'message' => $verifiedPhone]),
        ]);
    }

    public function test_new_user_registers_and_can_sign_in_with_verified_phone(): void
    {
        $this->fakeOtp();
        $this->postJson(route('register.phone.start'), ['phone' => '9888775140'])->assertOk();
        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
        $this->postJson(route('register.phone.verify'), ['access_token' => 'token'])->assertOk();
        $this->post(route('register'), ['name' => 'Customer', 'email' => 'customer@example.com', 'phone' => '9888775140', 'password' => 'password123', 'password_confirmation' => 'password123'])->assertRedirect(route('home'));
        $this->assertAuthenticated();
        $this->assertDatabaseHas('verified_phones', ['phone' => '9888775140']);
        $this->assertTrue(Hash::check('password123', User::first()->password));
        $this->post(route('logout'));
        $this->post(route('otp.send'), ['phone' => '9888775140']);
        $this->post(route('otp.verify'), ['access_token' => 'token'])->assertRedirect(route('home'));
        $this->assertAuthenticated();
    }

    public function test_mismatched_verified_identifier_cannot_authenticate(): void
    {
        $this->fakeOtp('919999999999');
        $this->post(route('otp.send'), ['phone' => '9888775140']);
        $this->post(route('otp.verify'), ['access_token' => 'token'])->assertSessionHasErrors('otp');
        $this->assertGuest();
        $this->assertDatabaseCount('verified_phones', 0);
    }

    public function test_existing_unverified_phone_is_not_used_to_sign_in_or_create_a_duplicate(): void
    {
        $this->fakeOtp();
        User::create(['name' => 'Existing', 'email' => 'old@example.com', 'phone' => '9888775140', 'password' => 'password123', 'is_active' => true]);
        $this->post(route('otp.send'), ['phone' => '9888775140']);
        $this->post(route('otp.verify'), ['access_token' => 'token'])->assertSessionHasErrors('phone');
        $this->assertGuest();
        $this->post(route('register'), ['name' => 'New', 'email' => 'new@example.com', 'phone' => '9888775140', 'password' => 'password123', 'password_confirmation' => 'password123'])->assertSessionHasErrors('phone');
        $this->assertGuest();
        $this->assertDatabaseCount('users', 1);
    }

    public function test_registration_requires_matching_verified_number(): void
    {
        $this->fakeOtp('919999999999');
        $this->postJson(route('register.phone.start'), ['phone' => '9888775140']);
        $this->postJson(route('register.phone.verify'), ['access_token' => 'token'])->assertUnprocessable();
        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_widget_token_requires_an_active_challenge(): void
    {
        $this->fakeOtp();
        $this->post(route('otp.verify'), ['access_token' => 'token'])->assertSessionHasErrors('otp');
        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
        Http::assertNothingSent();
    }

    public function test_provider_rejection_cannot_create_an_account(): void
    {
        Http::fake(['*/verifyAccessToken' => Http::response(['type' => 'error', 'message' => 'Invalid Access Token'])]);
        $this->postJson(route('register.phone.start'), ['phone' => '9888775140']);
        $this->postJson(route('register.phone.verify'), ['access_token' => 'invalid'])->assertUnprocessable();
        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_registration_rejects_missing_changed_and_expired_phone_verification(): void
    {
        $data = ['name' => 'New', 'email' => 'new@example.com', 'phone' => '9888775140', 'password' => 'password123', 'password_confirmation' => 'password123'];
        $this->post(route('register'), $data)->assertSessionHasErrors('phone');
        $this->fakeOtp();
        $this->postJson(route('register.phone.start'), ['phone' => $data['phone']])->assertOk();
        $this->postJson(route('register.phone.verify'), ['access_token' => 'token'])->assertOk();
        $this->post(route('register'), array_merge($data, ['phone' => '9876543210']))->assertSessionHasErrors('phone');
        $this->travel(11)->minutes();
        $this->post(route('register'), $data)->assertSessionHasErrors('phone');
        $this->assertDatabaseCount('users', 0);
    }

    public function test_existing_user_can_link_phone_and_changing_it_removes_link(): void
    {
        $this->fakeOtp();
        $user = User::create(['name' => 'Existing', 'email' => 'existing@example.com', 'phone' => '9888775140', 'password' => 'password123', 'is_active' => true]);
        $this->actingAs($user)->post(route('account.phone-otp.send'));
        $this->post(route('account.phone-otp.verify'), ['access_token' => 'token'])->assertRedirect(route('account.profile'));
        $this->assertDatabaseHas('verified_phones', ['user_id' => $user->id, 'phone' => '9888775140']);
        $this->put(route('account.profile.update'), ['name' => 'Existing', 'phone' => '9876543210'])->assertRedirect();
        $this->assertSame(0, DB::table('verified_phones')->count());
    }
}
