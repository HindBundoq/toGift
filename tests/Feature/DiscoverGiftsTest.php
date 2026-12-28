<?php

namespace Tests\Feature;

use App\Models\Occasion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DiscoverGiftsTest extends TestCase
{
    use RefreshDatabase;

    public function test_discover_filters_available_products_by_occasion_and_price(): void
    {
        $this->withoutVite();

        $occasion = Occasion::create([
            'name' => 'Christmas', 'slug' => 'christmas', 'is_personal' => false,
            'is_recurring' => true, 'is_active' => true, 'date' => '2026-12-25',
        ]);
        $first = $this->product(['price' => '12.000']);
        $second = $this->product(['price' => '18.000']);
        $expensive = $this->product(['price' => '60.000']);
        $soldOut = $this->product(['price' => '10.000', 'stock' => 0]);
        foreach ([$first, $second, $expensive, $soldOut] as $product) {
            $product->occasions()->attach($occasion->id);
        }
        $this->product(['price' => '15.000']);

        $this->get(route('products.index', [
            'occasion' => 'christmas', 'min' => 0, 'max' => 20, 'sort' => 'price_asc',
        ]))->assertOk()->assertViewHas('products', function ($products) use ($first, $second) {
            return $products->pluck('id')->all() === [$first->id, $second->id];
        });
    }

    public function test_discover_searches_store_names_and_preserves_wishlist_state(): void
    {
        $this->withoutVite();

        $product = $this->product();
        $product->store->update(['name' => 'Olive Gifts']);
        $this->product();

        $user = $this->person();
        $user->wishlistItems()->create(['product_id' => $product->id]);

        $this->actingAs($user)->get(route('products.index', ['q' => 'Olive']))
            ->assertOk()
            ->assertViewHas('products', fn ($products) => $products->pluck('id')->all() === [$product->id])
            ->assertViewHas('wishedIds', [$product->id]);
    }

    public function test_discover_preserves_guest_and_personal_wishlist_actions(): void
    {
        $this->withoutVite();
        $product = $this->product();

        $this->get(route('products.index'))
            ->assertOk()
            ->assertSee(route('login'), false);

        $this->actingAs($this->person())->get(route('products.index'))
            ->assertOk()
            ->assertSee(route('wishlist.store', $product), false);
    }

    public function test_discover_paginates_twelve_gifts_and_preserves_filters(): void
    {
        $this->withoutVite();

        for ($i = 0; $i < 13; $i++) {
            $this->product();
        }

        $first = $this->get(route('products.index', ['q' => 'Gift', 'sort' => 'newest']))
            ->assertOk()
            ->assertViewHas('products', fn ($products) => $products->count() === 12 && $products->total() === 13)
            ->assertSee('discover-page-pagination__control', false)
            ->assertSee('rel="next"', false);

        $nextUrl = $first->viewData('products')->nextPageUrl();
        $this->assertStringContainsString('q=Gift', $nextUrl);
        $this->assertStringContainsString('sort=newest', $nextUrl);

        $second = $this->get($nextUrl)
            ->assertOk()
            ->assertViewHas('products', fn ($products) => $products->count() === 1 && $products->currentPage() === 2)
            ->assertSee('rel="prev"', false);

        $this->assertEmpty(array_intersect(
            $first->viewData('products')->pluck('id')->all(),
            $second->viewData('products')->pluck('id')->all()
        ));
    }

    public function test_discover_rejects_inverted_price_range(): void
    {
        $this->from(route('products.index'))
            ->get(route('products.index', ['min' => 50, 'max' => 10]))
            ->assertRedirect(route('products.index'))
            ->assertSessionHasErrors('max');
    }

    public function test_category_filter_keeps_pagination_renderable_and_preserves_the_category(): void
    {
        $this->withoutVite();
        $category = \App\Models\Category::create(['name' => 'Flowers', 'slug' => 'flowers', 'is_active' => true]);
        for ($i = 0; $i < 13; $i++) {
            $this->product(['category_id' => $category->id]);
        }

        $response = $this->get(route('products.index', ['category' => 'flowers']))
            ->assertOk()
            ->assertViewHas('products', fn ($products) => $products->count() === 12 && $products->total() === 13)
            ->assertSee('Page 1 of 2');

        $this->assertStringContainsString('category=flowers', $response->viewData('products')->nextPageUrl());
    }
}
