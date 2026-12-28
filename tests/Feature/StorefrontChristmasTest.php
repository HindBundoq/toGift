<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StorefrontChristmasTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_and_personal_pages_share_the_localized_storefront_layout(): void
    {
        $this->withoutVite();

        $this->withSession(['locale' => 'ar'])->get(route('home'))
            ->assertOk()
            ->assertSee('lang="ar" dir="rtl"', false)
            ->assertSee(route('products.index'), false)
            ->assertDontSee('data-snow-toggle', false);

        $this->actingAs($this->person())->withSession(['locale' => 'en'])
            ->get(route('wishlist.index'))
            ->assertOk()
            ->assertSee('lang="en" dir="ltr"', false)
            ->assertSee('data-wishlist-studio', false)
            ->assertDontSee('data-storefront-snow', false);
    }

    public function test_catalog_and_wishlist_show_the_same_gift_without_forced_festive_decoration(): void
    {
        $this->withoutVite();
        $this->withSession(['locale' => 'en']);
        $product = $this->product(['name' => 'QA storefront gift']);
        $user = $this->person();
        $item = $user->wishlistItems()->create(['product_id' => $product->id]);

        $this->get(route('home'))->assertOk();
        $this->get(route('products.index'))->assertOk()
            ->assertSee($product->name)
            ->assertSee(route('products.show', $product), false)
            ->assertDontSee('festive-gift-ribbon', false);

        $this->actingAs($user)->get(route('wishlist.index'))
            ->assertOk()
            ->assertSee($product->name)
            ->assertDontSee('festive-gift-ribbon', false)
            ->assertSee(route('wishlist.destroy', $item), false);
    }
}
