<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Database\Seeders\MvpCategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MvpCategorySeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_categories_are_narrowed_without_deleting_products_or_wishes(): void
    {
        $mixed = Category::create(['name' => 'Jewelry & Watches', 'slug' => 'jewelry-watches', 'is_active' => true]);
        $electronics = Category::create(['name' => 'Electronics', 'slug' => 'electronics', 'is_active' => true]);
        $watch = $this->product(['category_id' => $mixed->id, 'name' => 'Midnight Dial Watch']);
        $bracelet = $this->product(['category_id' => $mixed->id, 'name' => 'Minimalist Chain Bracelet']);
        $camera = $this->product(['category_id' => $electronics->id, 'name' => 'Instant Camera']);
        $user = $this->person();
        $wish = $user->wishlistItems()->create(['product_id' => $camera->id]);

        $before = Product::count();
        $this->seed(MvpCategorySeeder::class);
        $this->seed(MvpCategorySeeder::class);

        $this->assertEqualsCanonicalizing([
            'chocolates', 'flowers', 'jewelry', 'watches', 'skin-body-care', 'perfumes', 'accessories-small-gifts',
        ], Category::active()->pluck('slug')->all());
        $this->assertSame($before, Product::count());
        $this->assertSame('watches', $watch->fresh()->category->slug);
        $this->assertSame('jewelry', $bracelet->fresh()->category->slug);
        $this->assertEquals($electronics->id, $camera->fresh()->category_id);
        $this->assertFalse($electronics->fresh()->is_active);
        $this->assertFalse(Product::available()->whereKey($camera->id)->exists());
        $this->assertDatabaseHas('wishlist_items', ['id' => $wish->id, 'product_id' => $camera->id]);

        $this->withoutVite();
        $this->get(route('products.index'))->assertOk()
            ->assertViewHas('categories', fn ($categories) => $categories->count() === 7);
    }
}
