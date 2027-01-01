<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminProductModerationTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_admin_can_moderate_and_block_requires_a_reason(): void
    {
        $product = $this->product();
        $url = route('admin.products.block', $product);
        foreach ([$this->person(), $product->store->owner] as $actor) {
            $this->actingAs($actor)->patchJson($url, ['action' => 'block', 'reason' => 'Unsafe gift'])->assertForbidden();
            $this->patchJson($url, ['action' => 'unblock'])->assertForbidden();
        }
        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->patchJson($url, ['action' => 'block'])->assertUnprocessable()->assertJsonValidationErrors('reason');
        $this->assertSame('active', $product->fresh()->status);
        $this->assertNull($product->fresh()->blocked_reason);
    }

    public function test_moderation_persists_reason_notifies_owner_and_prevents_republication(): void
    {
        $this->withoutVite();
        $product = $this->product();
        $owner = $product->store->owner;
        $admin = User::factory()->create(['role' => 'admin']);
        $url = route('admin.products.block', $product);
        $reason = 'Incorrect product category.';
        $this->actingAs($admin)->patch($url, ['action' => 'block', 'reason' => $reason])->assertRedirect();
        $this->assertDatabaseHas('products', ['id' => $product->id, 'status' => 'blocked', 'blocked_reason' => $reason]);
        $notice = $owner->notifications()->firstOrFail();
        $this->assertSame('Gift blocked', $notice->data['title']);
        $this->assertStringContainsString($reason, $notice->data['body']);
        $this->patch($url, ['action' => 'block', 'reason' => $reason])->assertRedirect();
        $this->assertSame(1, $owner->notifications()->count());

        $this->actingAs($owner)->patch(route('vendor.products.toggle', $product));
        $this->assertSame('blocked', $product->fresh()->status);
        $this->put(route('vendor.products.update', $product), [
            'name' => 'Corrected gift', 'description' => 'Corrected description',
            'category_id' => $product->category_id, 'price' => '20.000', 'stock' => 5,
            'status' => 'active', 'blocked_reason' => null,
        ])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseHas('products', ['id' => $product->id, 'name' => 'Corrected gift', 'status' => 'blocked', 'blocked_reason' => $reason]);

        $this->actingAs($this->person())->get(route('products.index'))
            ->assertOk()->assertViewHas('products', fn ($products) => ! $products->contains('id', $product->id));
        $this->get(route('products.show', $product->fresh()))->assertNotFound();

        $this->actingAs($admin)->patch($url, ['action' => 'unblock'])->assertRedirect();
        $this->assertDatabaseHas('products', ['id' => $product->id, 'status' => 'inactive', 'blocked_reason' => null]);
        $this->assertSame(2, $owner->notifications()->count());
        $this->assertTrue($owner->notifications()->get()->contains(fn ($notice) => $notice->data['title'] === 'Gift unblocked'));
        $this->actingAs($this->person())->get(route('products.show', $product->fresh()))->assertNotFound();
        $this->actingAs($owner)->patch(route('vendor.products.toggle', $product->fresh()))->assertRedirect();
        $this->assertSame('active', $product->fresh()->status);
    }
}
