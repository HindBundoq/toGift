<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StoreSustainabilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_badges_only_appear_after_admin_review_and_disappear_when_revoked(): void
    {
        $this->withoutVite();
        $store = $this->product()->store;
        $evidence = 'Private supplier documentation confirms recyclable packaging.';
        $this->actingAs($store->owner)->post(route('vendor.store.sustainability.store'), [
            'badge' => 'recyclable_packaging', 'evidence' => $evidence, 'status' => 'approved',
        ])->assertRedirect();

        $claim = $store->sustainabilityClaims()->sole();
        $this->assertSame('pending', $claim->status);
        $this->get(route('stores.show', $store))
            ->assertOk()->assertDontSee('Recyclable packaging')->assertDontSee($evidence);
        $this->get(route('stores.index'))
            ->assertOk()->assertDontSee('Recyclable packaging')->assertDontSee($evidence);

        $admin = User::factory()->admin()->create();
        $review = route('admin.stores.sustainability.update', [$store, $claim]);
        $this->actingAs($admin)->patch($review, ['decision' => 'approve'])->assertRedirect();
        $this->assertSame('approved', $claim->fresh()->status);
        $this->assertDatabaseHas('store_sustainability_claims', [
            'id' => $claim->id, 'reviewed_by' => $admin->id,
        ]);
        $this->get(route('stores.show', $store))
            ->assertOk()->assertSee('Recyclable packaging')->assertDontSee($evidence);
        $this->get(route('stores.index'))
            ->assertOk()->assertSee('Recyclable packaging')->assertDontSee($evidence);

        $this->patch($review, ['decision' => 'reject'])->assertRedirect();
        $this->get(route('stores.show', $store))
            ->assertOk()->assertDontSee('Recyclable packaging');
        $this->get(route('stores.index'))
            ->assertOk()->assertDontSee('Recyclable packaging');
    }

    public function test_claims_are_validated_unique_and_can_be_withdrawn_by_the_owner(): void
    {
        $store = $this->product()->store;
        $submit = route('vendor.store.sustainability.store');
        $this->actingAs($store->owner);
        $this->post($submit, ['badge' => 'unknown', 'evidence' => ''])->assertSessionHasErrors(['badge', 'evidence']);

        $data = ['badge' => 'eco_friendly', 'evidence' => 'Details of energy-saving practices.'];
        $this->post($submit, $data)->assertRedirect();
        $this->post($submit, $data)->assertSessionHasErrors('badge');
        $this->assertDatabaseCount('store_sustainability_claims', 1);

        $claim = $store->sustainabilityClaims()->sole();
        $otherStore = $this->product()->store;
        $withdraw = route('vendor.store.sustainability.destroy', $claim);
        $this->actingAs($otherStore->owner)->delete($withdraw)->assertNotFound();
        $this->patch(route('admin.stores.sustainability.update', [$store, $claim]), ['decision' => 'approve'])
            ->assertForbidden();

        $this->actingAs($store->owner)->delete($withdraw)->assertRedirect();
        $this->assertDatabaseCount('store_sustainability_claims', 0);
        $this->post($submit, $data)->assertRedirect();
        $this->assertSame('pending', $store->sustainabilityClaims()->sole()->status);
    }

    public function test_admin_cannot_review_a_claim_using_a_different_store(): void
    {
        $store = $this->product()->store;
        $otherStore = $this->product()->store;
        $claim = $store->sustainabilityClaims()->create([
            'badge' => 'cruelty_free', 'evidence' => 'Supplier policy on animal testing.',
        ]);

        $this->actingAs(User::factory()->admin()->create())
            ->patch(route('admin.stores.sustainability.update', [$otherStore, $claim]), ['decision' => 'approve'])
            ->assertNotFound();
        $this->assertSame('pending', $claim->fresh()->status);
    }
}
