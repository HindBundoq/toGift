<?php

namespace Tests\Feature\Auth;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $this->withoutVite();
        $response = $this->get('/register');

        $response->assertStatus(200)->assertSee('toGift')->assertSee('name="full_name"', false)->assertDontSee('name="username"', false)->assertDontSee('name="password_confirmation"', false);
    }

    public function test_new_users_can_register_without_email_verification(): void
    {
        $this->withoutVite();
        Notification::fake();

        $response = $this->post('/register', [
            'full_name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'StrongPass9!',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
        $user = auth()->user();
        $this->assertNull($user->email_verified_at);
        Notification::assertNotSentTo($user, VerifyEmail::class);

        $this->get('/dashboard')->assertRedirect(route('home'));
        $this->get(route('home'))->assertOk();
        $this->get(route('verification.notice'))->assertRedirect(route('dashboard'));
        $this->post(route('verification.send'))->assertRedirect(route('dashboard'));
        Notification::assertNotSentTo($user, VerifyEmail::class);
    }
    public function test_usernames_are_generated_and_unique(): void
    {
        Notification::fake();

        foreach (['one@example.com', 'two@example.com'] as $email) {
            $this->post('/register', [
                'full_name' => 'Lina Ahmad',
                'email' => $email,
                'password' => 'StrongPass9!',
            ])->assertSessionHasNoErrors();
            $user = auth()->user();
            $this->assertMatchesRegularExpression('/^lina_ahmad_[a-z0-9]{8}$/', $user->username);
            $this->assertSame('Lina', $user->first_name);
            $this->assertSame('Ahmad', $user->last_name);
            auth()->logout();
            $this->getJson(route('register.username-availability', ['username' => $user->username]))
                ->assertOk()->assertJson(['available' => false]);
        }

        $this->assertEquals(2, \App\Models\User::query()->distinct()->count('username'));
    }
    public function test_registration_requires_every_password_condition(): void
    {
        foreach (['Aa1!', 'lowercase9!', 'UPPERCASE9!', 'NoNumber!', 'NoSymbol9'] as $password) {
            $this->post('/register', [
                'full_name' => 'Test User',
                'email' => 'weak@example.com', 'password' => $password,
            ])->assertSessionHasErrors('password');
            $this->assertGuest();
            $this->assertDatabaseMissing('users', ['email' => 'weak@example.com']);
        }
    }
}
