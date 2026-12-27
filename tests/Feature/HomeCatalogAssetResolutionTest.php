<?php

namespace Tests\Feature;

use App\Models\Occasion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class HomeCatalogAssetResolutionTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_image_prefers_the_inventory_webp_without_changing_the_product_record(): void
    {
        Storage::fake('public');
        $product = $this->product(['image_path' => 'demo/products/gift-placeholder.svg']);
        Storage::disk('public')->put('products/'.$product->slug.'.webp', 'webp');

        $html = Blade::render('<x-product-image :product="$product" />', ['product' => $product]);

        $this->assertStringContainsString('/storage/products/'.$product->slug.'.webp', $html);
        $this->assertSame('demo/products/gift-placeholder.svg', $product->fresh()->image_path);
    }

    public function test_occasion_image_prefers_the_inventory_webp_for_seeded_demo_art(): void
    {
        Storage::fake('public');
        $occasion = Occasion::create([
            'name' => 'New Year', 'slug' => 'new-year', 'is_personal' => false,
            'is_recurring' => true, 'is_active' => true, 'date' => '2027-01-01',
            'image_path' => 'demo/occasions/new-year.svg',
        ]);
        Storage::disk('public')->put('occasions/new-year.webp', 'webp');

        $html = Blade::render('<x-occasion-art :occasion="$occasion" />', ['occasion' => $occasion]);

        $this->assertStringContainsString('/storage/occasions/new-year.webp', $html);
    }
}
