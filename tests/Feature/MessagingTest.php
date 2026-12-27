<?php

namespace Tests\Feature;

use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MessagingTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_list_and_tabs_show_only_the_signed_in_users_conversations(): void
    {
        [$me, $friend, $stranger] = [$this->person(), $this->person(), $this->person()];
        $store = $this->product()->store;
        $this->message($friend, $me, 'From a friend');
        $this->storeMessage($store, $me, 'From a store');
        $this->message($stranger, $friend, 'Not for me');

        $this->actingAs($me)->get(route('messages.index'))->assertOk()
            ->assertSee('From a friend')->assertSee('From a store')->assertDontSee('Not for me')
            ->assertSee('data-thread-unread="1"', false);
        $this->get(route('messages.index', ['tab' => 'people']))->assertSee('From a friend')->assertDontSee('From a store');
        $this->get(route('messages.index', ['tab' => 'stores']))->assertSee('From a store')->assertDontSee('From a friend');
    }

    public function test_opening_a_conversation_keeps_the_list_and_leaves_reading_to_the_poll(): void
    {
        [$me, $friend] = [$this->person(), $this->person()];
        $store = $this->product()->store;
        $this->message($friend, $me, 'Hello there');
        $this->storeMessage($store, $me, 'Order ready');

        $this->actingAs($me)->get(route('messages.show', $friend))->assertOk()
            ->assertSee('data-active-thread', false)->assertSee('data-message-form', false)->assertSee('Order ready');
        $this->assertNull(DB::table('personal_messages')->value('read_at'));

        $this->getJson(route('messages.poll', $friend))->assertOk()
            ->assertJsonPath('0.created_at', '2026-01-05T09:30:00+00:00');
        $this->assertNotNull(DB::table('personal_messages')->value('read_at'));

        $this->get(route('store-messages.show', $store))->assertOk()->assertSee('data-active-thread', false);
        $this->getJson(route('store-messages.poll', $store))->assertJsonPath('0.created_at', '2026-01-05T09:30:00+00:00');
    }

    public function test_the_list_is_paginated(): void
    {
        $me = $this->person();
        foreach (range(1, 31) as $number) {
            $this->message($this->person(), $me, "Note {$number}.");
        }

        $this->actingAs($me)->get(route('messages.index'))->assertDontSee('Note 1.');
        $this->get(route('messages.index', ['page' => 2]))->assertSee('Note 1.')->assertDontSee('Note 31.');
    }

    public function test_other_roles_and_guests_cannot_open_messaging(): void
    {
        $this->get(route('messages.index'))->assertRedirect(route('login'));
        $this->actingAs($this->product()->store->owner)->get(route('messages.index'))->assertForbidden();
    }

    private function message(User $from, User $to, string $body): void
    {
        DB::table('personal_messages')->insert(['sender_id' => $from->id, 'recipient_id' => $to->id, 'body' => $body, 'created_at' => '2026-01-05 09:30:00']);
    }

    private function storeMessage(Store $store, User $customer, string $body): void
    {
        DB::table('store_messages')->insert(['store_id' => $store->id, 'customer_id' => $customer->id, 'from_store' => true, 'body' => $body, 'created_at' => '2026-01-05 09:30:00']);
    }
}
