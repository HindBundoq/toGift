<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Services\HomeFeaturedProducts;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeFeaturedProductsTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_picks_distinct_available_stores_and_categories_deterministically(): void
    {
        $products = [];
        for ($i = 1; $i <= 5; $i++) {
            $category = Category::create(['name' => "Gift category {$i}", 'slug' => "gift-category-{$i}", 'is_active' => true]);
            $products[] = $this->product(['category_id' => $category->id]);
        }

        $service = app(HomeFeaturedProducts::class);
        $first = $service->forHomepage();
        $second = $service->forHomepage();

        $this->assertCount(4, $first);
        $this->assertCount(4, $first->pluck('store_id')->unique());
        $this->assertCount(4, $first->pluck('category_id')->unique());
        $this->assertSame($first->pluck('id')->all(), $second->pluck('id')->all());
        $this->assertEmpty(array_diff($first->pluck('id')->all(), collect($products)->pluck('id')->all()));
    }

    public function test_homepage_excludes_products_that_are_not_available(): void
    {
        $available = $this->product();
        $soldOut = $this->product(['stock' => 0]);
        $inactive = $this->product();
        $inactive->forceFill(['status' => 'inactive'])->save();
        $blocked = $this->product();
        $blocked->forceFill(['status' => 'blocked'])->save();
        $inactiveCategory = Category::create(['name' => 'Hidden gifts', 'slug' => 'hidden-gifts', 'is_active' => false]);
        $categoryProduct = $this->product(['category_id' => $inactiveCategory->id]);
        $expiredStoreProduct = $this->product();
        $expiredStoreProduct->store->forceFill(['subscription_ends_at' => now()->subDay()])->save();
        $pendingStoreProduct = $this->product();
        $pendingStoreProduct->store->forceFill(['status' => 'pending'])->save();

        $selected = app(HomeFeaturedProducts::class)->forHomepage();

        $this->assertSame([$available->id], $selected->pluck('id')->all());
        $this->assertNotContains($soldOut->id, $selected->pluck('id')->all());
        $this->assertNotContains($inactive->id, $selected->pluck('id')->all());
        $this->assertNotContains($blocked->id, $selected->pluck('id')->all());
        $this->assertNotContains($categoryProduct->id, $selected->pluck('id')->all());
        $this->assertNotContains($expiredStoreProduct->id, $selected->pluck('id')->all());
        $this->assertNotContains($pendingStoreProduct->id, $selected->pluck('id')->all());
    }

    public function test_homepage_falls_back_when_available_catalog_has_limited_diversity(): void
    {
        $first = $this->product();
        $second = $this->product();
        $second->forceFill(['store_id' => $first->store_id, 'category_id' => $first->category_id])->save();

        $selected = app(HomeFeaturedProducts::class)->forHomepage();

        $this->assertSame([$second->id, $first->id], $selected->pluck('id')->all());
    }
}
