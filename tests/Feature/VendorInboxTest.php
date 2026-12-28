<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class VendorInboxTest extends TestCase
{
    use RefreshDatabase;

    public function test_search_and_live_inbox_preserve_store_isolation_and_read_state(): void
    {
        $this->withoutVite();
        $store = $this->product()->store;
        $other = $this->product()->store;
        $customer = $this->person();
        $customer->forceFill(['first_name' => 'Maya', 'last_name' => 'InboxExample'])->save();
        $second = $this->person();

        $this->actingAs($customer)->postJson(route('store-messages.send', $store), [
            'body' => 'Can I add a gift note?',
        ])->assertCreated();
        $this->postJson(route('store-messages.send', $other), [
            'body' => 'Other shop private question',
        ])->assertCreated();
        $this->actingAs($second)->postJson(route('store-messages.send', $store), [
            'body' => 'Unrelated conversation',
        ])->assertCreated();

        $this->actingAs($store->owner)->get(route('vendor.inbox', ['q' => 'Maya InboxExample']))
            ->assertOk()->assertSee('Maya InboxExample')->assertDontSee('Unrelated conversation');

        $list = $this->getJson(route('vendor.inbox', ['inbox_fragment' => 1]))
            ->assertOk()->assertJsonStructure(['list', 'messages']);
        $this->assertStringContainsString('Can I add a gift note?', $list->json('list'));
        $this->assertStringNotContainsString('Other shop private question', $list->json('list'));
        $this->assertDatabaseHas('store_messages', [
            'store_id' => $store->id, 'customer_id' => $customer->id, 'read_at' => null,
        ]);

        $thread = $this->getJson(route('vendor.inbox', [
            'customer' => $customer->id, 'inbox_fragment' => 1,
        ]))->assertOk();
        $this->assertStringContainsString('Can I add a gift note?', $thread->json('messages'));
        $this->assertStringNotContainsString('Other shop private question', $thread->json('messages'));
        $this->assertNotNull(DB::table('store_messages')->where('store_id', $store->id)
            ->where('customer_id', $customer->id)->value('read_at'));
        $this->assertDatabaseHas('store_messages', [
            'store_id' => $store->id, 'customer_id' => $second->id, 'read_at' => null,
        ]);
        $this->assertDatabaseHas('store_messages', [
            'store_id' => $other->id, 'customer_id' => $customer->id, 'read_at' => null,
        ]);

        $this->actingAs($other->owner)->getJson(route('vendor.inbox', [
            'customer' => $second->id, 'inbox_fragment' => 1,
        ]))->assertNotFound();

        $this->actingAs($store->owner)->post(route('vendor.inbox.send', $customer), [
            'body' => 'Of course!',
        ])->assertRedirect(route('vendor.inbox', $customer));
        $this->actingAs($customer)->getJson(route('store-messages.poll', $store))
            ->assertOk()->assertJsonFragment(['body' => 'Of course!', 'mine' => false]);
    }
}
