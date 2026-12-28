<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class VendorOperationsTest extends TestCase
{
    use RefreshDatabase;

    private function orderFor(Product $product, string $status = 'paid'): Order
    {
        $recipient = $this->person(['first_name' => 'QA Recipient', 'last_name' => 'Private surname']);
        $sender = $this->person(['first_name' => 'Private sender']);
        $order = new Order([
            'recipient_id' => $recipient->id,
            'product_id' => $product->id,
            'product_price' => $product->price,
            'delivery_fee' => config('wishly.delivery_fee'),
            'gift_message' => 'QA gift card note',
            'delivery_phone' => $recipient->phone,
            'delivery_governorate' => $recipient->governorate,
            'delivery_address' => 'QA confidential delivery address',
        ]);
        $order->forceFill([
            'sender_id' => $sender->id,
            'status' => $status,
            'paid_at' => $status === 'pending_payment' ? null : now(),
        ])->save();

        return $order;
    }

    public function test_orders_use_the_owner_navigation_and_show_only_store_scoped_paid_orders(): void
    {
        $this->withoutVite();
        $product = $this->product(['name' => 'QA own gift']);
        $other = $this->product(['name' => 'QA other gift']);
        $paid = $this->orderFor($product);
        $ready = $this->orderFor($product, 'ready');
        $unpaid = $this->orderFor($product, 'pending_payment');
        $foreignOrder = $this->orderFor($other);

        $this->actingAs($product->store->owner)->withSession(['locale' => 'en'])
            ->get(route('vendor.orders.index'))->assertOk()
            ->assertSee('class="dash owner-dashboard"', false)
            ->assertSee('owner-sidebar', false)
            ->assertSee(route('vendor.inbox'), false)
            ->assertSee($paid->number())->assertSee($ready->number())
            ->assertSee('QA gift card note')->assertSee('QA Recipient')
            ->assertDontSee($unpaid->number())->assertDontSee($foreignOrder->number())
            ->assertDontSee('QA confidential delivery address')->assertDontSee('Private surname')->assertDontSee('Private sender')
            ->assertViewHas('counts', fn ($counts) => (int) $counts['paid'] === 1 && (int) $counts['ready'] === 1 && $counts->sum() == 2);

        $this->get(route('vendor.orders.index', ['q' => $paid->number()]))
            ->assertOk()->assertViewHas('orders', fn ($orders) => $orders->pluck('id')->all() === [$paid->id]);
        $this->get(route('vendor.orders.index', ['status' => 'ready']))
            ->assertOk()->assertSee($ready->number())->assertDontSee($paid->number())
            ->assertDontSee('Start preparing')->assertDontSee('Mark ready');
        $this->withSession(['locale' => 'ar'])->get(route('vendor.orders.index'))
            ->assertOk()->assertSee('dir="rtl"', false)->assertSee('بدء التجهيز');
    }

    public function test_vendor_can_prepare_and_mark_ready_but_cannot_deliver_or_modify_foreign_orders(): void
    {
        Notification::fake();
        $order = $this->orderFor($this->product());
        $other = $this->orderFor($this->product());
        $this->actingAs($order->product->store->owner);

        $this->patchJson(route('vendor.orders.update', $other), ['status' => 'preparing'])->assertForbidden();
        $this->patchJson(route('vendor.orders.update', $order), ['status' => 'delivered'])->assertUnprocessable();
        $this->patch(route('vendor.orders.update', $order), ['status' => 'ready'])->assertSessionHas('error');
        $this->assertSame('paid', $order->fresh()->status);
        $this->patch(route('vendor.orders.update', $order), ['status' => 'preparing'])->assertSessionHas('success');
        $this->assertSame('preparing', $order->fresh()->status);
        $this->patch(route('vendor.orders.update', $order), ['status' => 'ready'])->assertSessionHas('success');
        $this->assertSame('ready', $order->fresh()->status);
    }

    public function test_subscription_shares_navigation_and_uses_real_store_history_and_approval(): void
    {
        $this->withoutVite();
        $store = $this->product()->store;
        $other = $this->product()->store;

        $this->actingAs($store->owner)->withSession(['locale' => 'en'])
            ->get(route('vendor.subscription'))->assertOk()
            ->assertSee('class="dash owner-dashboard"', false)
            ->assertSee(route('vendor.inbox'), false)
            ->assertSee('Free trial')->assertSee('No payments yet.')
            ->assertSee(route('vendor.subscription.renew'), false);

        foreach ([$store, $other] as $index => $ownerStore) {
            $payment = Payment::create([
                'user_id' => $ownerStore->owner_id, 'store_id' => $ownerStore->id,
                'type' => 'subscription', 'amount' => $index ? '99.990' : '10.000',
                'stripe_session_id' => 'qa-subscription-'.$ownerStore->id,
                'expires_at' => now()->addMinutes(30),
            ]);
            $payment->forceFill(['status' => 'paid', 'paid_at' => now()])->save();
        }
        $this->get(route('vendor.subscription'))->assertOk()
            ->assertSee('Monthly plan')->assertDontSee('99.990')
            ->assertViewHas('history', fn ($history) => $history->count() === 1 && $history->first()->store_id === $store->id);

        $store->forceFill(['subscription_ends_at' => now()->subDay()])->save();
        $this->withSession(['locale' => 'ar'])->get(route('vendor.subscription'))->assertOk()
            ->assertSee('dir="rtl"', false)->assertSee('سجل المدفوعات')->assertSee('انتهى اشتراكك.');

        $store->forceFill(['status' => 'suspended'])->save();
        $this->get(route('vendor.subscription'))->assertOk()
            ->assertDontSee(route('vendor.subscription.renew'), false);
    }
}
