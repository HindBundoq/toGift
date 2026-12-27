<?php

namespace Tests\Feature;

use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StoresDirectoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_category_search_only_matches_stores_with_available_products(): void
    {
        $this->withoutVite();
        $category = Category::create(['name' => 'Chocolates', 'slug' => 'chocolates', 'is_active' => true]);
        $matching = $this->product(['category_id' => $category->id]);
        $this->product(['category_id' => $category->id, 'stock' => 0]);
        $this->product();

        $this->get(route('stores.index', ['category' => 'chocolates']))
            ->assertOk()
            ->assertViewHas('stores', fn ($stores) => $stores->pluck('id')->all() === [$matching->store_id])
            ->assertSee('store-gallery-card', false)
            ->assertSee(route('stores.show', $matching->store), false)
            ->assertDontSee('store-gallery-card__rating', false)
            ->assertDontSee('storefront-store-card__location', false)
            ->assertDontSee('storefront-store-card__bottom', false);
    }

    public function test_store_pagination_preserves_search_and_uses_numbered_controls(): void
    {
        $this->withoutVite();
        for ($i = 0; $i < 13; $i++) {
            $this->product();
        }

        $response = $this->get(route('stores.index', ['q' => 'Shop']));
        $response->assertOk()
            ->assertSee('stores-directory__pagination', false)
            ->assertSee('rel="next"', false)
            ->assertSee('aria-current="page"', false);
        $next = $response->viewData('stores')->nextPageUrl();
        $this->assertStringContainsString('q=Shop', $next);
        $this->get($next)->assertOk()->assertSee('rel="prev"', false);
    }
}
