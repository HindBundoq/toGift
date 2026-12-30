<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class VendorSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_vendor_can_update_account_and_password_without_leaving_vendor_settings(): void
    {
        $this->withoutVite();
        $owner = $this->product()->store->owner;
        $this->actingAs($owner)->get(route('vendor.settings.edit'))
            ->assertOk()
            ->assertSee('Account details')
            ->assertSee('owner-dashboard', false)
            ->assertSee(route('vendor.settings.update'), false);

        $this->patch(route('vendor.settings.update'), [
            'first_name' => 'Lina',
            'last_name' => $owner->last_name,
            'username' => $owner->username,
            'email' => $owner->email,
        ])->assertSessionHasNoErrors()->assertRedirect(route('vendor.settings.edit'));

        $this->assertSame('Lina', $owner->fresh()->first_name);
        $this->assertNotNull($owner->fresh()->email_verified_at);

        $this->from(route('vendor.settings.edit'))->put(route('password.update'), [
            'current_password' => 'wrong-password',
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ])->assertSessionHasErrors('current_password');

        $this->from(route('vendor.settings.edit'))->put(route('password.update'), [
            'current_password' => 'password',
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ])->assertSessionHasNoErrors()->assertRedirect(route('vendor.settings.edit'));
        $this->assertTrue(Hash::check('new-password-123', $owner->fresh()->password));
    }

    public function test_personal_store_owner_settings_do_not_change_gifting_preferences(): void
    {
        $this->withoutVite();
        $owner = $this->product()->store->owner;
        $owner->forceFill([
            'role' => 'user',
            'wishlist_visibility' => 'followers',
            'occasion_reminders' => true,
            'bio' => 'My personal bio',
        ])->save();

        $this->actingAs($owner)->withSession(['locale' => 'ar'])
            ->get(route('vendor.settings.edit'))->assertOk()
            ->assertSee('<html lang="ar" dir="rtl">', false)
            ->assertSee('بيانات الحساب')
            ->assertSee(route('profile.edit'), false);

        $this->patch(route('vendor.settings.update'), [
            'first_name' => 'New name',
            'last_name' => $owner->last_name,
            'username' => $owner->username,
            'email' => $owner->email,
            'bio' => 'Do not change',
            'wishlist_visibility' => 'public',
            'occasion_reminders' => false,
            'role' => 'admin',
        ])->assertSessionHasNoErrors()->assertRedirect(route('vendor.settings.edit'));

        $owner->refresh();
        $this->assertSame('New name', $owner->first_name);
        $this->assertSame('My personal bio', $owner->bio);
        $this->assertSame('followers', $owner->wishlist_visibility);
        $this->assertTrue($owner->occasion_reminders);
        $this->assertSame('user', $owner->role);
    }

    public function test_store_settings_require_store_access_and_validate_account_fields(): void
    {
        $this->withoutVite();
        $person = $this->person();
        $this->actingAs($person)->get(route('vendor.settings.edit'))->assertForbidden();
        $this->patch(route('vendor.settings.update'), [])->assertForbidden();

        $owner = $this->product()->store->owner;
        $this->actingAs($owner)->patch(route('vendor.settings.update'), [
            'first_name' => '',
            'last_name' => $owner->last_name,
            'username' => $person->username,
            'email' => $person->email,
        ])->assertSessionHasErrors(['first_name', 'username', 'email']);

        $this->patch(route('vendor.settings.update'), [
            'first_name' => $owner->first_name,
            'last_name' => $owner->last_name,
            'username' => $owner->username,
            'email' => 'vendor-new-address@example.test',
        ])->assertSessionHasNoErrors()->assertRedirect(route('vendor.settings.edit'));
        $this->assertNull($owner->fresh()->email_verified_at);
        $this->get(route('vendor.settings.edit'))->assertRedirect(route('verification.notice'));
    }
}
