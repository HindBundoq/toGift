<?php

namespace Tests\Feature;

use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MerchantOnboardingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->withSession(['locale' => 'ar']);
    }

    public function test_guests_get_the_offer_and_account_form_in_both_languages(): void
    {
        $this->withSession(['locale' => 'en'])->get('/sell')->assertOk()
            ->assertSee('90 days free')->assertSee('10 JOD')
            ->assertSee('per month after trial')->assertSee('Trial starts after store approval')
            ->assertSee('name="to" value="sell"', false)
            ->assertSee(route('register', ['to' => 'sell']), false)
            ->assertSee(route('password.request'), false)
            ->assertSee('name="email"', false)
            ->assertSee('name="password"', false)
            ->assertDontSee('Google');

        $this->get('/sell?lang=ar')->assertOk()->assertSee('dir="rtl"', false)->assertSee('ابدأ البيع على toGift');
    }

    public function test_signing_in_or_registering_from_the_partner_page_continues_to_the_application(): void
    {
        $user = User::factory()->create(['email' => 'shop@example.com']);
        $this->post(route('login'), ['email' => $user->email, 'password' => 'password', 'to' => 'sell'])
            ->assertRedirect(route('vendor.application'));
        $this->assertSame('user', $user->fresh()->role);
        $this->post(route('logout'));

        $this->get(route('register', ['to' => 'sell']))->assertOk();
        $this->post(route('register'), [
            'first_name' => 'Lina', 'last_name' => 'Saleh', 'username' => 'lina.shop', 'email' => 'lina@example.com',
            'password' => 'Secret123!', 'password_confirmation' => 'Secret123!',
        ])->assertRedirect(route('vendor.application'));
        $this->assertSame('user', User::where('email', 'lina@example.com')->value('role'));
        $this->assertDatabaseCount('stores', 0);
    }

    public function test_the_partner_page_sends_signed_in_users_to_the_right_step(): void
    {
        $user = User::factory()->create(['phone' => '0791112222']);
        $this->actingAs($user)->get('/sell')->assertRedirect(route('vendor.application'));
        $this->get(route('vendor.application'))->assertOk()->assertSee('0791112222');

        $store = new Store(['name' => 'Flowers', 'slug' => 'flowers', 'phone' => '0790000000', 'governorate' => 'Amman', 'address' => 'Amman']);
        $store->owner_id = $user->id;
        foreach (['pending', 'rejected', 'suspended'] as $status) {
            $store->status = $status;
            $store->save();
            $this->actingAs($user->fresh())->get('/sell')->assertRedirect(route('vendor.application'));
            $this->get(route('vendor.application'))->assertOk();
        }

        $store->update(['name' => 'Flowers']);
        $store->forceFill(['status' => 'approved'])->save();
        $this->actingAs($user->fresh())->get('/sell')->assertRedirect(route('vendor.dashboard'));

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get('/sell')->assertRedirect(route('dashboard'));
    }

    public function test_existing_personal_account_submits_only_one_application_and_keeps_its_role(): void
    {
        $user = User::factory()->create();
        $data = [
            'store_name' => 'متجر الورد',
            'phone' => '+962 790000000',
            'governorate' => 'Amman',
            'address' => 'Amman',
            'owner_id' => 999,
            'status' => 'approved',
        ];

        $this->actingAs($user)->post('/sell/apply', $data)
            ->assertRedirect(route('vendor.application', ['lang' => 'ar']));
        $this->assertDatabaseHas('stores', ['owner_id' => $user->id, 'status' => 'pending']);
        $this->assertSame('user', $user->fresh()->role);
        $this->assertDatabaseCount('users', 1);
        $this->actingAs($user)->post('/sell/apply', $data);
        $this->assertDatabaseCount('stores', 1);
        $this->actingAs($user->fresh());
        $this->get('/sell/apply')->assertOk()->assertSee('طلبك بانتظار الموافقة');
        $this->get('/vendor')->assertForbidden();
        $this->get('/wishlist')->assertOk();
    }

    public function test_only_approved_personal_owner_can_open_store_dashboard(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post('/sell/apply', [
            'store_name' => 'Flowers', 'phone' => '0790000000',
            'governorate' => 'Amman', 'address' => 'Amman',
        ]);
        $store = Store::where('owner_id', $user->id)->firstOrFail();
        $store->forceFill(['status' => 'approved', 'subscription_ends_at' => now()->addMonth()])->save();

        $this->actingAs($user->fresh());
        $this->get('/vendor')->assertOk();
        $this->get('/wishlist')->assertOk();
        $this->get('/admin')->assertForbidden();

        $store->forceFill(['status' => 'suspended'])->save();
        $this->actingAs($user->fresh());
        $this->get('/vendor')->assertForbidden();
        $this->get('/sell/apply')->assertOk()->assertSee('تم إيقاف المتجر');
    }

    public function test_unverified_personal_owner_can_apply_but_must_verify_before_dashboard(): void
    {
        \Illuminate\Support\Facades\Notification::fake();
        $user = User::factory()->unverified()->create();
        $this->actingAs($user)->post('/sell/apply', [
            'store_name' => 'Flowers', 'phone' => '0790000000',
            'governorate' => 'Amman', 'address' => 'Amman',
        ])->assertRedirect(route('vendor.application', ['lang' => 'ar']));
        $store = Store::where('owner_id', $user->id)->firstOrFail();
        $store->forceFill(['status' => 'approved', 'subscription_ends_at' => now()->addMonth()])->save();
        $this->actingAs($user->fresh());
        $this->get('/vendor')->assertRedirect(route('verification.notice'));
        $this->get('/verify-email')->assertOk();
        $this->post(route('verification.send'))->assertSessionHas('status', 'verification-link-sent');
        \Illuminate\Support\Facades\Notification::assertSentTo($user, \Illuminate\Auth\Notifications\VerifyEmail::class);
        $this->get('/wishlist')->assertOk();
    }

    public function test_admin_cannot_apply_and_rejected_owner_can_resubmit(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get('/sell/apply')->assertForbidden();
        $user = User::factory()->create();
        $data = ['store_name' => 'Flowers', 'phone' => '0790000000', 'governorate' => 'Amman', 'address' => 'Amman'];
        $this->actingAs($user)->post('/sell/apply', $data);
        $store = Store::where('owner_id', $user->id)->firstOrFail();
        $store->forceFill(['status' => 'rejected', 'rejection_reason' => 'Update address'])->save();
        $this->get('/sell/apply?edit=1')->assertOk();
        $this->post('/sell/apply', array_merge($data, ['address' => 'New address']));
        $this->assertDatabaseHas('stores', ['id' => $store->id, 'status' => 'pending', 'rejection_reason' => null, 'address' => 'New address']);
    }
}
