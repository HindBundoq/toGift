<?php

namespace Tests\Feature;

use App\Models\Store;
use App\Models\User;
use App\Notifications\StoreStatusChanged;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StoreFeedbackPresentationTest extends TestCase
{
    use RefreshDatabase;

    public function test_notification_explains_reason_and_next_step_without_promising_new_trial(): void
    {
        app()->setLocale('en');
        $store = new Store;
        $store->forceFill(['status' => 'rejected', 'rejection_reason' => 'QA: upload a registration document.']);
        $notification = new class($store) extends StoreStatusChanged {
            public function qaFeedbackBody(): string
            {
                return $this->body();
            }
        };

        $this->assertStringContainsString('QA: upload a registration document.', $notification->qaFeedbackBody());
        $this->assertStringContainsString('submit your updated application', $notification->qaFeedbackBody());

        $store->forceFill(['status' => 'suspended', 'rejection_reason' => 'QA: resolve outstanding orders.']);
        $this->assertStringContainsString('QA: resolve outstanding orders.', $notification->qaFeedbackBody());
        $this->assertStringContainsString('Only the administration can reinstate', $notification->qaFeedbackBody());

        $store->forceFill(['status' => 'approved', 'rejection_reason' => null, 'subscription_ends_at' => now()->subDay()]);
        $this->assertStringContainsString('renew your subscription', $notification->qaFeedbackBody());
        $store->subscription_ends_at = now()->addDay();
        $this->assertStringContainsString('subscription is active', $notification->qaFeedbackBody());
        $this->assertStringNotContainsString('free trial has started', $notification->qaFeedbackBody());

        app()->setLocale('ar');
        $store->forceFill(['status' => 'rejected', 'rejection_reason' => 'QA feedback']);
        $this->assertStringContainsString('QA feedback', $notification->qaFeedbackBody());
        $this->assertStringContainsString('أعد تقديم', $notification->qaFeedbackBody());
    }

    public function test_owner_can_read_feedback_for_both_rejected_and_suspended_applications(): void
    {
        $this->withoutVite();
        $owner = User::factory()->create();
        $this->actingAs($owner)->post(route('vendor.apply.store'), [
            'store_name' => 'QA Gift Studio', 'phone' => '0790000000',
            'governorate' => 'Amman', 'address' => 'QA address',
        ])->assertRedirect();

        $store = $owner->store()->firstOrFail();
        $store->forceFill(['status' => 'rejected', 'rejection_reason' => 'QA: missing document'])->save();
        $this->get(route('vendor.application', ['lang' => 'en']))
            ->assertOk()->assertSee('QA: missing document')->assertSee('Edit application and resubmit');

        $store->forceFill(['status' => 'suspended', 'rejection_reason' => 'QA: unresolved order'])->save();
        $this->get(route('vendor.application', ['lang' => 'en']))
            ->assertOk()->assertSee('QA: unresolved order')->assertDontSee('Edit application and resubmit');

        $this->actingAs(User::factory()->create())->get(route('vendor.application', ['lang' => 'en']))
            ->assertOk()->assertDontSee('QA: unresolved order');
    }
}
