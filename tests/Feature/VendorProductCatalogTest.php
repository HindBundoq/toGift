<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VendorProductCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_counts_and_filters_only_include_the_owners_products(): void
    {
        $this->withoutVite();
        $low = $this->product(['name' => 'QA low stock', 'stock' => 3]);
        $out = $low->replicate();
        $out->forceFill(['name' => 'QA sold out', 'slug' => 'qa-sold-out', 'stock' => 0])->save();
        $other = $this->product(['name' => 'QA other store', 'stock' => 2]);

        $this->actingAs($low->store->owner)->withSession(['locale' => 'en'])
            ->get(route('vendor.products.index'))
            ->assertOk()
            ->assertViewHas('counts', ['total' => 2, 'active' => 2, 'low' => 1, 'out' => 1])
            ->assertSee('data-owner-catalog', false)
            ->assertSee('id="product-view" value="table"', false)
            ->assertSee(route('products.show', $low), false)
            ->assertDontSee(route('products.show', $out), false)
            ->assertDontSee($other->name);

        $this->get(route('vendor.products.index', ['stock' => 'low', 'view' => 'grid']))
            ->assertOk()->assertSee($low->name)->assertDontSee($out->name)
            ->assertViewHas('products', fn ($products) => $products->pluck('id')->all() === [$low->id])
            ->assertSee('id="product-view" value="grid"', false);

        $this->get(route('vendor.products.index', ['stock' => 'out']))
            ->assertOk()->assertSee($out->name)->assertDontSee($low->name);
    }

    public function test_catalog_preserves_owner_permissions_and_has_a_localized_empty_state(): void
    {
        $this->withoutVite();
        $product = $this->product();
        $other = $this->product();

        $this->actingAs($product->store->owner)
            ->get(route('vendor.products.edit', $other))->assertForbidden();
        $this->patch(route('vendor.products.toggle', $other))->assertForbidden();

        $this->withSession(['locale' => 'ar'])
            ->get(route('vendor.products.index', ['q' => 'no-matching-product']))
            ->assertOk()->assertSee('dir="rtl"', false)
            ->assertSee('لا توجد منتجات مطابقة للبحث.')
            ->assertSee('إضافة منتج');
    }
}
