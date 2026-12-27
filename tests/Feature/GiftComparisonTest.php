<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class GiftComparisonTest extends TestCase
{
    use RefreshDatabase;

    public function test_comparison_is_no_longer_available(): void
    {
        $this->assertFalse(Route::has('gift-comparison.index'));
        $this->get('/gift-comparison')->assertNotFound();
    }

    public function test_gift_pages_keep_wishlist_actions_without_comparison(): void
    {
        $this->withoutVite();
        $product = $this->product();

        $this->actingAs($this->person())->get(route('products.index'))
            ->assertOk()
            ->assertDontSee('data-compare-product', false)
            ->assertDontSee('data-compare-tray', false)
            ->assertSee(route('wishlist.store', $product), false);

        $this->get(route('products.show', $product))
            ->assertOk()
            ->assertDontSee('/gift-comparison', false)
            ->assertSee(route('wishlist.store', $product), false);
    }
}
