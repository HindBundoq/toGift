<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StoreFollowTest extends TestCase
{
    use RefreshDatabase;

    public function test_follow_and_unfollow_are_idempotent_and_update_the_public_count(): void
    {
        $this->withoutVite();
        $store = $this->product()->store;
        $user = $this->person();
        $other = $this->person();
        $other->followedStores()->attach($store);

        $this->actingAs($user);
        $this->get(route('stores.show', $store))
            ->assertOk()->assertViewHas('isFollowing', false);

        for ($i = 0; $i < 2; $i++) {
            $this->post(route('stores.follow', $store))->assertRedirect(route('stores.show', $store));
        }
        $this->assertDatabaseCount('store_followers', 2);
        $this->get(route('stores.show', $store))
            ->assertOk()
            ->assertViewHas('isFollowing', true)
            ->assertViewHas('store', fn ($profile) => (int) $profile->followers_count === 2)
            ->assertSee(route('stores.unfollow', $store), false);

        for ($i = 0; $i < 2; $i++) {
            $this->delete(route('stores.unfollow', $store))->assertRedirect(route('stores.show', $store));
        }
        $this->assertDatabaseMissing('store_followers', ['store_id' => $store->id, 'user_id' => $user->id]);
        $this->assertDatabaseHas('store_followers', ['store_id' => $store->id, 'user_id' => $other->id]);
        $this->get(route('stores.show', $store))
            ->assertOk()
            ->assertViewHas('isFollowing', false)
            ->assertViewHas('store', fn ($profile) => (int) $profile->followers_count === 1);
    }

    public function test_guest_can_see_count_but_cannot_follow_or_unfollow(): void
    {
        $this->withoutVite();
        $store = $this->product()->store;
        $this->get(route('stores.show', $store))
            ->assertOk()
            ->assertViewHas('isFollowing', false)
            ->assertViewHas('store', fn ($profile) => (int) $profile->followers_count === 0);

        $this->post(route('stores.follow', $store))->assertRedirect(route('login'));
        $this->delete(route('stores.unfollow', $store))->assertRedirect(route('login'));
        $this->assertDatabaseCount('store_followers', 0);
    }

    public function test_vendor_admin_and_inactive_users_cannot_follow(): void
    {
        $store = $this->product()->store;
        foreach ([User::factory()->vendor()->create(), User::factory()->admin()->create()] as $user) {
            $this->actingAs($user)->post(route('stores.follow', $store))->assertForbidden();
            $this->delete(route('stores.unfollow', $store))->assertForbidden();
        }

        $this->actingAs($this->person(['is_active' => false]))
            ->post(route('stores.follow', $store))->assertRedirect(route('login'));
        $this->assertDatabaseCount('store_followers', 0);
    }

    public function test_follow_requires_an_approved_store_but_not_an_active_subscription(): void
    {
        $store = $this->product()->store;
        $store->forceFill(['status' => 'pending'])->save();
        $this->actingAs($this->person())
            ->post(route('stores.follow', $store))->assertNotFound();
        $this->delete(route('stores.unfollow', $store))->assertNotFound();
        $this->assertDatabaseCount('store_followers', 0);

        $store->forceFill(['status' => 'approved', 'subscription_ends_at' => now()->subDay()])->save();
        $this->post(route('stores.follow', $store))->assertRedirect(route('stores.show', $store));
        $this->assertDatabaseCount('store_followers', 1);
    }
}
