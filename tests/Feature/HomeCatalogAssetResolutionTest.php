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

    public function test_home_uses_approved_photo_for_a_demo_product_with_missing_upload(): void
    {
        Storage::fake('public');
        $product = $this->product(['name' => 'Minimalist Chain Bracelet', 'image_path' => 'products/missing.webp']);
        $html = Blade::render('<x-home-v2-product-media :product="$product" />', ['product' => $product]);
        $this->assertStringContainsString('images/home-v2/tiles/product-bracelet.webp', $html);
        $this->assertStringContainsString('loading="lazy"', $html);
    }

    public function test_home_uses_matching_photo_for_known_demo_editions(): void
    {
        Storage::fake('public');
        foreach ([
            'Minimalist Chain Bracelet — Celebration Set' => 'bracelet',
            'Woven Wall Hanging — Signature Edition' => 'woven',
            'Storytime Puppet Pair — Celebration Set' => 'puppet',
            'Reading Notes Journal — Jordanian Maker Edition' => 'journal',
        ] as $name => $photo) {
            $product = $this->product(['name' => $name, 'image_path' => 'demo/products/gift-placeholder.svg']);
            $html = Blade::render('<x-home-v2-product-media :product="$product" />', ['product' => $product]);
            $this->assertStringContainsString('images/home-v2/tiles/product-'.$photo.'.webp', $html);
        }
    }

    public function test_personal_home_uses_new_demo_photos_and_does_not_replace_real_avatars(): void
    {
        $product = $this->product(['name' => 'Chocolate Moments', 'image_path' => 'demo/products/gift-placeholder.svg']);
        $html = Blade::render('<x-home-v2-product-media :product="$product" />', ['product' => $product]);
        $this->assertStringContainsString('product-chocolate-moments.webp', $html);

        $person = $this->person(['first_name' => 'Omar', 'last_name' => 'Haddad', 'username' => 'demo_user_121']);
        $html = Blade::render('<x-home-avatar :user="$person" />', ['person' => $person]);
        $this->assertStringContainsString('people/demo_user_121.webp', $html);

        $other = $this->person(['first_name' => 'Omar', 'last_name' => 'Haddad']);
        $html = Blade::render('<x-home-avatar :user="$person" />', ['person' => $other]);
        $this->assertStringNotContainsString('people/demo_user_121.webp', $html);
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
