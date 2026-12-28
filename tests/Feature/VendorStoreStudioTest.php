<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VendorStoreStudioTest extends TestCase
{
    use RefreshDatabase;

    public function test_saved_store_identity_is_used_on_public_profile_and_cards(): void
    {
        $this->withoutVite();
        Storage::fake('public');
        Storage::fake('local');
        $store = $this->product()->store;
        Storage::disk('public')->put('store-covers/old.png', 'old');
        $store->forceFill(['cover_path' => 'store-covers/old.png', 'document_path' => 'store-documents/private.pdf'])->save();
        $customer = $this->person();
        $store->followers()->attach($customer);
        $this->actingAs($store->owner)->get(route('vendor.store.edit'))
            ->assertOk()->assertViewHas('store', fn ($s) => $s->followers_count === 1)
            ->assertSee('Change cover')->assertSee(route('vendor.inbox'), false);

        $this->put(route('vendor.store.update'), [
            'name' => 'Updated store identity', 'description' => 'A new description',
            'phone' => $store->phone, 'governorate' => $store->governorate, 'address' => $store->address,
            'cover' => UploadedFile::fake()->image('cover.png', 800, 300),
            'logo' => UploadedFile::fake()->image('logo.png', 80, 80),
        ])->assertSessionHasNoErrors()->assertRedirect();

        $store->refresh();
        Storage::disk('public')->assertExists($store->cover_path);
        Storage::disk('public')->assertExists($store->logo_path);
        Storage::disk('public')->assertMissing('store-covers/old.png');
        $cover = Storage::disk('public')->url($store->cover_path);
        $logo = Storage::disk('public')->url($store->logo_path);

        $this->actingAs($customer)->get(route('stores.show', $store))->assertOk()
            ->assertSee('Updated store identity')->assertSee($cover, false)->assertSee($logo, false)
            ->assertViewHas('store', fn ($s) => $s->followers_count === 1)
            ->assertSee(route('stores.unfollow', $store), false)
            ->assertSee(route('store-messages.show', $store), false)
            ->assertDontSee('private.pdf');
        $this->get(route('stores.index', ['q' => 'Updated store identity']))->assertOk()
            ->assertSee($cover, false)->assertSee($logo, false);
        $html = Blade::render('<x-home-v2-store-media :store="$store" />', ['store' => $store]);
        $this->assertStringContainsString($cover, $html);
    }

    public function test_customer_message_and_store_reply_are_connected_and_private(): void
    {
        $this->withoutVite();
        $store = $this->product()->store;
        $other = $this->product()->store;
        $customer = $this->person();

        // A personal account with an approved store may also receive customer messages.
        $store->owner->forceFill(['role' => 'user'])->save();
        $this->actingAs($customer)->postJson(route('store-messages.send', $store), ['body' => 'Is gift wrapping available?'])->assertCreated();
        $this->actingAs($other->owner)->get(route('vendor.inbox', $customer))->assertNotFound();
        $this->post(route('vendor.inbox.send', $customer), ['body' => 'Not my conversation'])->assertNotFound();

        $this->actingAs($store->owner)->get(route('vendor.store.edit'))
            ->assertOk()->assertViewHas('unreadMessages', 1);
        $this->get(route('vendor.inbox', $customer))->assertOk()->assertSee('Is gift wrapping available?');
        $this->assertDatabaseHas('store_messages', ['store_id' => $store->id, 'customer_id' => $customer->id, 'from_store' => false]);
        $this->assertNotNull(DB::table('store_messages')->where('store_id', $store->id)->where('customer_id', $customer->id)->first()->read_at);
        $this->post(route('vendor.inbox.send', $customer), ['body' => 'Yes, it is!'])->assertRedirect(route('vendor.inbox', $customer));
        $this->post(route('stores.follow', $store))->assertForbidden();
        $this->postJson(route('store-messages.send', $store), ['body' => 'self'])->assertNotFound();

        $this->actingAs($customer)->getJson(route('store-messages.poll', $store))
            ->assertOk()->assertJsonFragment(['body' => 'Yes, it is!', 'mine' => false]);
    }
}
