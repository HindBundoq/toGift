<?php

namespace Tests\Feature;

use App\Models\Store;
use App\Models\User;
use App\Notifications\StoreStatusChanged;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminStoreVerificationTest extends TestCase
{
    use RefreshDatabase;

    private function application(User $owner): Store
    {
        $this->actingAs($owner)->withSession(['locale' => 'en'])->post(route('vendor.apply.store'), [
            'store_name' => 'QA Gift Studio',
            'phone' => '0790000000',
            'governorate' => 'Amman',
            'address' => 'QA address',
        ])->assertRedirect();

        return $owner->store()->firstOrFail();
    }

    public function test_missing_document_and_unchecked_review_block_approval(): void
    {
        Storage::fake('local');
        Notification::fake();
        $store = $this->application(User::factory()->create());
        $this->actingAs(User::factory()->admin()->create())->patchJson(route('admin.stores.approve', $store), [
            'review_details' => '1', 'review_document' => '1', 'review_activity' => '1',
        ])->assertUnprocessable()->assertJsonValidationErrors('decision');

        $store->forceFill(['document_path' => 'store-documents/test.pdf'])->save();
        Storage::disk('local')->put('store-documents/test.pdf', 'test');
        $this->patchJson(route('admin.stores.approve', $store), [])
            ->assertUnprocessable()->assertJsonValidationErrors(['review_details', 'review_document', 'review_activity']);

        $this->assertSame('pending', $store->fresh()->status);
        Notification::assertNothingSent();
    }

    public function test_rejection_feedback_resubmission_and_first_approval(): void
    {
        $this->withoutVite();
        Storage::fake('local');
        Notification::fake();
        $owner = User::factory()->create();
        $admin = User::factory()->admin()->create();
        $store = $this->application($owner);
        $other = User::factory()->create();

        $this->actingAs($admin)->withSession(['locale' => 'en'])
            ->patch(route('admin.stores.reject', $store), [
                'reason_code' => 'missing_document', 'rejection_reason' => 'QA: upload the registration PDF.',
            ])->assertSessionHasNoErrors();
        $this->assertSame('rejected', $store->fresh()->status);
        $this->assertStringContainsString('QA: upload the registration PDF.', $store->fresh()->rejection_reason);
        Notification::assertSentTo($owner, StoreStatusChanged::class);
        Notification::assertNotSentTo($other, StoreStatusChanged::class);

        $this->patchJson(route('admin.stores.approve', $store))->assertUnprocessable();
        $this->actingAs($owner)->get(route('vendor.application', ['lang' => 'en']))
            ->assertOk()->assertSee('QA: upload the registration PDF.');
        $this->actingAs($other)->get(route('vendor.application', ['lang' => 'en']))
            ->assertOk()->assertDontSee('QA: upload the registration PDF.');

        $this->actingAs($owner)->post(route('vendor.apply.store'), [
            'store_name' => 'QA Gift Studio', 'phone' => '0790000000', 'governorate' => 'Amman',
            'address' => 'QA address', 'document' => UploadedFile::fake()->create('registration.pdf', 50, 'application/pdf'),
        ])->assertSessionHasNoErrors();
        $store->refresh();
        $this->assertSame('pending', $store->status);
        $this->assertNull($store->rejection_reason);
        $this->assertDatabaseCount('stores', 1);
        $this->assertTrue(Storage::disk('local')->exists($store->document_path));

        $this->patchJson(route('admin.stores.approve', $store))->assertForbidden();
        $this->actingAs($admin)->patch(route('admin.stores.approve', $store), [
            'review_details' => '1', 'review_document' => '1', 'review_activity' => '1',
        ])->assertSessionHasNoErrors();
        $store->refresh();
        $this->assertSame('approved', $store->status);
        $this->assertTrue($store->hasActiveSubscription());
        $this->assertNotNull($store->approved_at);
        $approvedAt = $store->approved_at->toDateTimeString();
        $endsAt = $store->subscription_ends_at->toDateTimeString();

        $this->patch(route('admin.stores.suspend', $store), ['reason_code' => 'other', 'rejection_reason' => 'QA suspension'])
            ->assertSessionHasNoErrors();
        $this->assertSame('QA suspension', $store->fresh()->rejection_reason);
        $this->patch(route('admin.stores.approve', $store), ['review_reinstate' => '1'])->assertSessionHasNoErrors();
        $store->refresh();
        $this->assertSame($approvedAt, $store->approved_at->toDateTimeString());
        $this->assertSame($endsAt, $store->subscription_ends_at->toDateTimeString());
        $this->assertNull($store->rejection_reason);
    }
}
