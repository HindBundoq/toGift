<?php

namespace Tests\Feature;

use App\Models\Occasion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VendorProductEditorTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_and_edit_use_the_same_localized_editor_and_the_saved_photo(): void
    {
        $this->withoutVite();
        Storage::fake('public');
        $product = $this->product();
        $path = 'products/'.$product->slug.'.webp';
        Storage::disk('public')->put($path, 'legacy photo');

        $this->actingAs($product->store->owner)->withSession(['locale' => 'en'])
            ->get(route('vendor.products.create'))->assertOk()
            ->assertSee('Product details')->assertSee('Pricing &amp; inventory', false)
            ->assertSee('name="image"', false)->assertDontSee('product-analyze', false);

        $this->get(route('vendor.products.edit', $product))->assertOk()
            ->assertSee('data-current-image="'.Storage::disk('public')->url($path).'"', false)
            ->assertSee($product->name)->assertSee('Save changes');

        $this->withSession(['locale' => 'ar'])
            ->get(route('vendor.products.edit', $product))->assertOk()
            ->assertSee('dir="rtl"', false)->assertSee('تفاصيل المنتج')->assertSee('حفظ التعديلات');
    }

    public function test_vendor_upload_replaces_the_displayed_photo_even_with_a_legacy_slug_file(): void
    {
        $this->withoutVite();
        Storage::fake('public');
        $product = $this->product();
        $legacy = 'products/'.$product->slug.'.webp';
        Storage::disk('public')->put($legacy, 'legacy photo');
        $occasion = Occasion::create([
            'name' => 'QA Gift Occasion', 'slug' => 'qa-gift-occasion',
            'is_active' => true, 'is_personal' => true,
        ]);

        $this->actingAs($product->store->owner)
            ->put(route('vendor.products.update', $product), [
                'name' => 'Updated gift', 'description' => 'New description',
                'category_id' => $product->category_id, 'price' => '24.500',
                'stock' => 3, 'occasions' => [$occasion->id],
                'image' => UploadedFile::fake()->image('new-gift.jpg', 600, 600),
            ])->assertSessionHasNoErrors()->assertRedirect(route('vendor.products.index'));

        $product->refresh();
        $this->assertSame('Updated gift', $product->name);
        $this->assertEquals(3, $product->stock);
        $this->assertEquals([$occasion->id], $product->occasions()->pluck('occasions.id')->all());
        Storage::disk('public')->assertExists($product->image_path);
        Storage::disk('public')->assertExists($legacy);
        $url = Storage::disk('public')->url($product->image_path);
        $this->assertSame([$url], $product->photoUrls());

        $this->withSession(['locale' => 'en'])->get(route('vendor.products.edit', $product))
            ->assertOk()->assertSee('data-current-image="'.$url.'"', false);
        $this->actingAs($this->person())->get(route('products.show', $product))
            ->assertOk()->assertSee($url, false);
    }

    public function test_vendor_can_publish_a_new_product_with_an_uploaded_photo(): void
    {
        Storage::fake('public');
        $existing = $this->product();
        $store = $existing->store;

        $this->actingAs($store->owner)->post(route('vendor.products.store'), [
            'name' => 'QA new gift', 'description' => 'New gift description',
            'category_id' => $existing->category_id, 'price' => '15.500',
            'stock' => 8, 'image' => UploadedFile::fake()->image('gift.png', 400, 400),
        ])->assertSessionHasNoErrors()->assertRedirect(route('vendor.products.index'));

        $created = $store->products()->where('name', 'QA new gift')->firstOrFail();
        $this->assertEquals(8, $created->stock);
        $this->assertSame('15.500', $created->price);
        Storage::disk('public')->assertExists($created->image_path);
        $this->assertSame([Storage::disk('public')->url($created->image_path)], $created->photoUrls());
    }

    public function test_invalid_inputs_and_foreign_product_updates_are_rejected(): void
    {
        $product = $this->product();
        $other = $this->product();

        $this->actingAs($product->store->owner)
            ->putJson(route('vendor.products.update', $other), [])
            ->assertForbidden();

        $this->postJson(route('vendor.products.store'), [
            'name' => 'Invalid gift', 'description' => 'Test',
            'category_id' => $product->category_id, 'price' => '20.001', 'stock' => -1,
        ])->assertUnprocessable()->assertJsonValidationErrors(['stock', 'image']);
        $this->assertDatabaseMissing('products', ['name' => 'Invalid gift']);
    }
}
