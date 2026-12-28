<?php

namespace Tests\Feature;

use App\Models\WishlistItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WishlistTest extends TestCase
{
    use RefreshDatabase;

    public function test_same_product_cannot_be_wished_twice(): void
    {
        $user = $this->person();
        $product = $this->product();

        $this->actingAs($user)->post(route('wishlist.store', $product));
        $this->actingAs($user)->post(route('wishlist.store', $product))->assertSessionHasErrors();

        $this->assertSame(1, WishlistItem::count());
    }

    public function test_widget_can_add_a_catalog_gift_through_the_existing_wishlist_action(): void
    {
        $user = $this->person();
        $product = $this->product();

        $this->actingAs($user)->postJson(route('wishlist.store', $product))
            ->assertOk()->assertJsonPath('wished', true);

        $this->assertDatabaseHas('wishlist_items', ['user_id' => $user->id, 'product_id' => $product->id]);
    }

    public function test_wishlist_limit_is_enforced(): void
    {
        config(['wishly.wishlist_limit' => 2]);
        $user = $this->person();

        foreach (range(1, 3) as $i) {
            $this->actingAs($user)->post(route('wishlist.store', $this->product()));
        }

        $this->assertSame(2, $user->wishlistItems()->count());
    }

    public function test_followers_only_wishlist_is_hidden_from_strangers(): void
    {
        $owner = $this->person(['wishlist_visibility' => 'followers']);
        $this->actingAs($owner)->post(route('wishlist.store', $this->product()));
        $follower = $this->person();
        $follower->following()->attach($owner->id);

        $this->withoutVite();
        $this->withSession(['locale' => 'en']);
        $this->actingAs($this->person())->get(route('profiles.show', $owner))->assertSee('Only followers can see this wishlist');
        $this->actingAs($follower)->get(route('profiles.show', $owner))->assertDontSee('Only followers can see this wishlist');
    }

    public function test_single_wishlist_has_no_quantity_or_collection_management(): void
    {
        $this->withoutVite();
        $this->withSession(['locale' => 'en']);
        $owner = $this->person();

        $this->actingAs($owner)->get(route('wishlist.index'))
            ->assertOk()->assertSee('Your wishlist is empty')->assertSee('Copy link');

        $product = $this->product(['name' => 'Single wishlist gift']);
        $this->post(route('wishlist.store', $product), ['quantity' => 99])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('wishlist_items', [
            'user_id' => $owner->id,
            'product_id' => $product->id,
            'quantity' => 1,
            'wishlist_collection_id' => null,
        ]);

        $this->get(route('wishlist.index'))
            ->assertOk()->assertSee('Single wishlist gift')
            ->assertDontSee('Desired quantity')->assertDontSee('Move to list')
            ->assertDontSee('Create list');

        foreach (['wishlist.collections.store', 'wishlist.collections.update', 'wishlist.collections.destroy', 'wishlist.items.update'] as $route) {
            $this->assertFalse(\Illuminate\Support\Facades\Route::has($route));
        }
    }

    public function test_legacy_wishes_remain_private_and_global_privacy_is_an_upper_bound(): void
    {
        $this->withoutVite();
        $this->withSession(['locale' => 'en']);
        $owner = $this->person(['wishlist_visibility' => 'followers']);
        $private = $this->product(['name' => 'Private legacy gift']);
        $public = $this->product(['name' => 'Public legacy gift']);

        foreach (['private' => $private, 'public' => $public] as $visibility => $product) {
            $collection = new \App\Models\WishlistCollection(['name' => $visibility, 'visibility' => $visibility]);
            $collection->user_id = $owner->id;
            $collection->save();
            $owner->wishlistItems()->create(['product_id' => $product->id])
                ->forceFill(['wishlist_collection_id' => $collection->id, 'quantity' => 2])->save();
        }

        $this->get(route('profiles.show', $owner))
            ->assertOk()->assertDontSee('Public legacy gift')->assertDontSee('Private legacy gift');

        $follower = $this->person();
        $follower->following()->attach($owner->id);
        $this->actingAs($follower)->get(route('profiles.show', $owner))
            ->assertOk()->assertSee('Public legacy gift')->assertDontSee('Private legacy gift');

        $this->actingAs($owner)->get(route('wishlist.index'))
            ->assertOk()->assertSee('Public legacy gift')->assertSee('Private legacy gift')->assertSee('Only me');

        $service = app(\App\Services\WishlistService::class);
        $owner->update(['wishlist_visibility' => 'public']);
        $this->assertFalse($service->canViewItem($owner->wishlistItems()->where('product_id', $private->id)->firstOrFail(), null));
        $this->assertTrue($service->canViewItem($owner->wishlistItems()->where('product_id', $public->id)->firstOrFail(), null));
        $this->actingAs($this->person())->get(route('profiles.wishlist', ['user' => $owner->username]))
            ->assertOk()->assertSee('Public legacy gift')->assertDontSee('Private legacy gift');
    }

    public function test_shared_wishlist_only_shows_active_visible_wishes(): void
    {
        $this->withoutVite();
        $this->withSession(['locale' => 'en']);
        $owner = $this->person(['wishlist_visibility' => 'public']);
        $active = $this->product(['name' => 'Shared active gift']);
        $granted = $this->product(['name' => 'Already granted gift']);
        $owner->wishlistItems()->create(['product_id' => $active->id]);
        $owner->wishlistItems()->create(['product_id' => $granted->id])->forceFill(['gifted_at' => now()])->save();

        $url = route('profiles.wishlist', ['user' => $owner->username]);
        $this->get($url)->assertOk()->assertSee('Shared active gift')->assertDontSee('Already granted gift');

        $owner->update(['wishlist_visibility' => 'followers']);
        $this->get($url)->assertOk()->assertSee('Only followers can see this wishlist')->assertDontSee('Shared active gift');

        $follower = $this->person();
        $follower->following()->attach($owner->id);
        $this->actingAs($follower)->get($url)->assertOk()->assertSee('Shared active gift');

        $this->actingAs($owner)->get(route('wishlist.index'))
            ->assertOk()->assertSee($url)->assertSee('Shared active gift')->assertDontSee('Already granted gift')->assertDontSee('View my profile link');
        $this->get(route('wishlist.index', ['tab' => 'granted']))
            ->assertOk()->assertSee('Already granted gift')->assertDontSee('Shared active gift');
        $this->get(route('wishlist.index', ['tab' => 'group']))
            ->assertOk()->assertSee('No group gifts yet');
    }

    public function test_users_cannot_follow_themselves(): void
    {
        $user = $this->person();

        $this->actingAs($user)->post(route('follows.store', $user))->assertStatus(422);
    }
}
