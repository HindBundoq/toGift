<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminStoreManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_directory_filters_and_counts_are_database_backed(): void
    {
        $this->withoutVite();
        $first = $this->product()->store;
        $second = $this->product()->store;
        $first->forceFill(['name' => 'QA Rose Studio', 'status' => 'pending', 'governorate' => 'Amman', 'subscription_ends_at' => null])->save();
        $second->forceFill(['name' => 'QA Cedar Studio', 'status' => 'approved', 'governorate' => 'Irbid', 'subscription_ends_at' => now()->addMonth()])->save();

        $this->actingAs(User::factory()->admin()->create())->get(route('admin.stores.index', [
            'status' => 'pending', 'q' => 'Rose Studio', 'governorate' => 'Amman', 'subscription' => 'not_started',
        ]))->assertOk()
            ->assertViewHas('stores', fn ($stores) => $stores->total() === 1 && $stores->first()->id === $first->id)
            ->assertViewHas('counts', fn ($counts) => (int) $counts['pending'] === 1 && (int) $counts['approved'] === 1);

        $this->get(route('admin.stores.index', ['q' => $second->owner->email, 'subscription' => 'active']))
            ->assertOk()->assertViewHas('stores', fn ($stores) => $stores->total() === 1 && $stores->first()->id === $second->id);
    }

    public function test_store_insights_are_scoped_and_do_not_show_delivery_details(): void
    {
        $this->withoutVite();
        $product = $this->product();
        $other = $this->product();
        $recipient = $this->person();
        $order = new Order([
            'recipient_id' => $recipient->id,
            'product_id' => $product->id,
            'product_price' => $product->price,
            'delivery_fee' => config('wishly.delivery_fee'),
            'delivery_phone' => $recipient->phone,
            'delivery_governorate' => $recipient->governorate,
            'delivery_address' => 'QA confidential recipient address',
        ]);
        $order->forceFill(['sender_id' => $this->person()->id, 'status' => 'paid', 'paid_at' => now()])->save();

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.stores.show', ['store' => $product->store, 'range' => '7d']))
            ->assertOk()->assertViewHas('insights', fn ($stats) => array_sum($stats['activity']['values']) === 1)
            ->assertDontSee('QA confidential recipient address');
        $this->get(route('admin.stores.show', ['store' => $other->store, 'range' => '7d']))
            ->assertOk()->assertViewHas('insights', fn ($stats) => array_sum($stats['activity']['values']) === 0);
    }

    public function test_non_admin_cannot_open_store_management(): void
    {
        $store = $this->product()->store;

        $this->actingAs($store->owner)->get(route('admin.stores.index'))->assertForbidden();
        $this->get(route('admin.stores.show', $store))->assertForbidden();
        $this->actingAs($this->person())->get(route('admin.stores.show', $store))->assertForbidden();
    }
}
