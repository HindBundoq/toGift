<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use Mockery;
use Tests\TestCase;

class GoogleAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config([
            'services.google.client_id' => 'test-client',
            'services.google.client_secret' => 'test-secret',
            'services.google.redirect' => 'http://localhost/auth/google/callback',
        ]);
    }

    private function intent(string $context = 'personal', string $screen = 'login'): array
    {
        return ['context' => $context, 'screen' => $screen, 'expires' => now()->addMinutes(10)->timestamp];
    }

    private function google(string $id, string $email, bool $verified = true): void
    {
        $provider = Mockery::mock(\Laravel\Socialite\Two\GoogleProvider::class);
        $provider->shouldReceive('user')->once()->andReturn(
            (new GoogleUser)->setRaw(['email_verified' => $verified])->map([
                'id' => $id, 'email' => $email, 'name' => 'Lina Ahmad',
            ])
        );
        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($provider);
    }

    public function test_all_public_auth_entry_points_have_google_when_configured(): void
    {
        foreach (['/login', '/register', '/vendor/login', '/sell'] as $url) {
            $this->get($url)->assertOk()->assertSee('Continue with Google');
        }
        $this->withSession(['locale' => 'ar'])->get('/register')
            ->assertOk()->assertSee('dir="rtl"', false)->assertSee('المتابعة باستخدام Google');
    }

    public function test_unconfigured_google_has_no_nonfunctional_button(): void
    {
        config(['services.google.client_id' => null]);
        $this->get('/login')->assertOk()
            ->assertDontSee('href="'.route('google.redirect', ['context' => 'personal', 'screen' => 'login']).'"', false)
            ->assertDontSee('Google sign-in is not configured yet')
            ->assertSee('name="password"', false);
        $this->get(route('google.redirect'))->assertRedirect(route('login'))->assertSessionHas('error');
    }

    public function test_redirect_uses_state_and_callback_rejects_an_invalid_state(): void
    {
        $response = $this->get(route('google.redirect'));
        $response->assertRedirect();
        $this->assertStringStartsWith('https://accounts.google.com/', $response->headers->get('Location'));
        $response->assertSessionHas('state')->assertSessionHas('google.intent');
        $this->get(route('google.callback', ['state' => 'bad-state', 'code' => 'fake']))
            ->assertRedirect(route('login'))->assertSessionHas('error');
        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_google_creates_one_personal_account_and_uses_persistent_identity(): void
    {
        $this->google('google-123', 'lina@gmail.com');
        $this->withSession(['google.intent' => $this->intent()])->get(route('google.callback'))
            ->assertRedirect(route('dashboard', absolute: false));
        $user = User::where('email', 'lina@gmail.com')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertSame('google-123', $user->google_id);
        $this->assertTrue($user->hasVerifiedEmail());
        $this->assertSame('user', $user->role);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_existing_account_requires_password_before_google_is_linked(): void
    {
        $user = User::factory()->unverified()->create(['email' => 'lina@gmail.com']);
        $this->google('google-456', $user->email);
        $this->withSession(['google.intent' => $this->intent()])->get(route('google.callback'))
            ->assertRedirect(route('google.link'));
        $this->assertGuest();
        $this->assertNull($user->fresh()->google_id);
        $this->get(route('google.link'))->assertOk();
        $this->post(route('google.link.store'), ['password' => 'wrong'])->assertSessionHasErrors('password');
        $this->assertGuest();
        $this->post(route('google.link.store'), ['password' => 'password'])
            ->assertRedirect(route('dashboard', absolute: false));
        $this->assertAuthenticatedAs($user);
        $this->assertSame('google-456', $user->fresh()->google_id);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_vendor_onboarding_keeps_personal_role_and_requires_store_approval(): void
    {
        $this->google('vendor-123', 'owner@gmail.com');
        $this->withSession(['google.intent' => $this->intent('sell', 'sell')])->get(route('google.callback'))
            ->assertRedirect(route('vendor.application'));
        $this->assertSame('user', auth()->user()->role);
        $this->assertDatabaseCount('stores', 0);
        $this->get(route('vendor.dashboard'))->assertForbidden();
    }

    public function test_returning_google_user_signs_in_by_provider_id(): void
    {
        $user = User::factory()->create(['email' => 'lina@gmail.com']);
        $user->forceFill(['google_id' => 'linked-google'])->save();
        $this->google('linked-google', 'changed@gmail.com');
        $this->withSession(['google.intent' => $this->intent()])->get(route('google.callback'))
            ->assertRedirect(route('dashboard', absolute: false));
        $this->assertAuthenticatedAs($user);
        $this->assertSame('lina@gmail.com', $user->fresh()->email);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_admin_account_cannot_sign_in_with_google(): void
    {
        $user = User::factory()->admin()->create(['email' => 'admin@gmail.com']);
        $this->google('admin-google', $user->email);
        $this->withSession(['google.intent' => $this->intent()])->get(route('google.callback'))
            ->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertNull($user->fresh()->google_id);
    }

    public function test_unverified_google_email_is_rejected(): void
    {
        $this->google('unverified', 'bad@example.com', false);
        $this->withSession(['google.intent' => $this->intent()])->get(route('google.callback'))
            ->assertRedirect(route('login'))->assertSessionHas('error');
        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_disabled_linked_account_cannot_sign_in(): void
    {
        $user = User::factory()->create(['email' => 'disabled@gmail.com']);
        $user->forceFill(['is_active' => false, 'google_id' => 'disabled-google'])->save();
        $this->google('disabled-google', $user->email);
        $this->withSession(['google.intent' => $this->intent()])->get(route('google.callback'))
            ->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_external_google_email_does_not_skip_store_email_verification(): void
    {
        $this->google('external-google', 'lina@example.com');
        $this->withSession(['google.intent' => $this->intent()])->get(route('google.callback'))
            ->assertRedirect(route('dashboard', absolute: false));
        $this->assertNull(auth()->user()->email_verified_at);
    }
}
