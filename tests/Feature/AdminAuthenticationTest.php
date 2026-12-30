<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_has_a_dedicated_login_and_can_sign_out(): void
    {
        $this->withoutVite();
        $admin = User::factory()->admin()->create();

        $this->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.login'))->assertOk()
            ->assertSee('Admin sign in')
            ->assertSee(route('admin.login.store'), false)
            ->assertDontSee(route('register'), false)
            ->assertDontSee('Continue with Google');

        $this->post(route('admin.login.store'), [
            'email' => $admin->email,
            'password' => 'password',
        ])->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);
        $this->get(route('admin.dashboard'))->assertOk();
        $this->get(route('admin.login'))->assertRedirect(route('admin.dashboard'));
        $this->post(route('logout'))->assertRedirect(route('admin.login'));
        $this->assertGuest();
    }

    public function test_admin_credentials_are_rejected_at_public_and_vendor_login(): void
    {
        $admin = User::factory()->admin()->create();
        foreach ([route('login'), route('vendor.login.store')] as $url) {
            $this->post($url, [
                'email' => $admin->email,
                'password' => 'password',
            ])->assertSessionHasErrors('email');
            $this->assertGuest();
        }
    }

    public function test_personal_and_vendor_accounts_cannot_use_admin_login_even_with_forged_role(): void
    {
        foreach ([User::factory()->create(), User::factory()->vendor()->create()] as $user) {
            $this->post(route('admin.login.store'), [
                'email' => $user->email,
                'password' => 'password',
                'role' => 'admin',
            ])->assertSessionHasErrors('email');
            $this->assertGuest();
        }
    }

    public function test_admin_login_preserves_verification_and_active_account_checks(): void
    {
        $inactive = User::factory()->admin()->create(['is_active' => false]);
        $this->post(route('admin.login.store'), [
            'email' => $inactive->email, 'password' => 'password',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        $unverified = User::factory()->admin()->unverified()->create();
        $this->post(route('admin.login.store'), [
            'email' => $unverified->email, 'password' => 'password',
        ])->assertRedirect(route('admin.dashboard'));
        $this->get(route('admin.dashboard'))->assertRedirect(route('verification.notice'));
    }

    public function test_admin_login_does_not_replace_existing_personal_session_and_supports_arabic(): void
    {
        $this->withoutVite();
        $user = User::factory()->create();
        $this->actingAs($user)->withSession(['locale' => 'ar'])
            ->get(route('admin.login'))->assertOk()
            ->assertSee('<html lang="ar" dir="rtl">', false)
            ->assertSee('أنت مسجّل الدخول بحساب غير إداري.')
            ->assertDontSee(route('admin.login.store'), false);
        $this->get(route('admin.dashboard'))->assertForbidden();
        $this->assertAuthenticatedAs($user);
    }
}
