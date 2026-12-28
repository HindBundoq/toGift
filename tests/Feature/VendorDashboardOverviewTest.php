<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VendorDashboardOverviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_inventory_and_followers_are_store_scoped_and_empty_sales_have_no_fake_chart(): void
    {
        $this->withoutVite();
        $product = $this->product(['stock' => 3]);
        $store = $product->store;
        $this->product(['stock' => 12]); // A different store.
        $store->followers()->attach($this->person()->id);

        $this->actingAs($store->owner)->get(route('vendor.dashboard'))->assertOk()
            ->assertViewHas('followers', 1)
            ->assertViewHas('stockCounts', ['healthy' => 0, 'low' => 1, 'out' => 0])
            ->assertSee('data-chart="doughnut"', false)
            ->assertSee('data-chart="line"', false)
            ->assertSee('data-legend="false"', false)
            ->assertSee('No orders yet')
            ->assertSee('Paid orders will appear here.')
            ->assertViewHas('stats', fn ($stats) => array_sum($stats['series']['values']) == 0)
            ->assertDontSee('data-chart="bar"', false)
            ->assertDontSee('Coming soon');
    }

    public function test_store_without_products_has_a_first_product_action(): void
    {
        $this->withoutVite();
        $product = $this->product();
        $store = $product->store;
        $product->delete();

        $this->actingAs($store->owner)->get(route('vendor.dashboard'))->assertOk()
            ->assertViewHas('productCount', 0)
            ->assertSee('Add your first product')
            ->assertDontSee('data-chart="doughnut"', false)
            ->assertSee('owner-recent--wide');
    }
}
