<?php

namespace Database\Seeders;

use App\Support\Money;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class AdminReviewDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new RuntimeException('Demo data is only allowed locally or in tests.');
        }

        DB::transaction(function (): void {
            $users = DB::table('users')->where('role', 'user')->where('is_active', true)
                ->where('email', 'like', 'demo.user.%@togift.test')->orderBy('id')->limit(10)->get();
            $products = DB::table('products')->join('stores', 'stores.id', '=', 'products.store_id')
                ->where('products.status', 'active')->where('products.stock', '>', 0)
                ->where('stores.status', 'approved')->where('stores.subscription_ends_at', '>', now())
                ->orderBy('products.id')->select('products.*')->limit(10)->get();
            if ($users->count() < 2 || $products->isEmpty()) {
                throw new RuntimeException('At least two active demo users and one available gift are required.');
            }

            $statuses = ['pending_payment', 'preparing', 'preparing', 'ready', 'out_for_delivery',
                'delivered', 'delivered', 'delivered', 'delivered', 'cancelled'];
            $reviews = [
                [5, 'Beautiful packaging and lovely gift.', 'approved', null],
                [2, 'التغليف كان أقل من المتوقع والتوصيل تأخر.', 'approved', null],
                [1, 'The seller is an idiot.', 'flagged', 'Personal insults'],
                [5, 'Visit my profile for promotional offers!', 'rejected', 'Promotional spam'],
            ];

            foreach ($statuses as $i => $status) {
                $session = 'tg-admin-review-demo-v1-'.($i + 1);
                if (DB::table('payments')->where('stripe_session_id', $session)->exists()) {
                    continue;
                }
                $sender = $users[$i % $users->count()];
                $recipient = $users[($i + 1) % $users->count()];
                $product = $products[$i % $products->count()];
                $created = $status === 'pending_payment' ? now()->subMinutes(2) : now()->subDays($i >= 5 ? 10 + $i : 2);
                $finished = $created->copy()->addDay();
                $fee = config('wishly.delivery_fee', 3);
                $pending = $status === 'pending_payment';
                $cancelled = $status === 'cancelled';
                $delivered = $status === 'delivered';
                $orderId = DB::table('orders')->insertGetId([
                    'sender_id' => $sender->id, 'recipient_id' => $recipient->id,
                    'product_id' => $product->id, 'product_price' => $product->price,
                    'delivery_fee' => $fee, 'gift_message' => 'A little something to make you smile.',
                    'delivery_phone' => '+962 79 555 0000', 'delivery_governorate' => 'Amman',
                    'delivery_address' => 'Fictional demo address, Amman', 'status' => $status,
                    'paid_at' => $pending ? null : $created,
                    'delivered_at' => $delivered ? $finished : null,
                    'cancelled_at' => $cancelled ? $finished : null,
                    'created_at' => $created, 'updated_at' => ($delivered || $cancelled) ? $finished : $created,
                ]);
                DB::table('payments')->insert([
                    'user_id' => $sender->id, 'type' => 'gift', 'order_id' => $orderId,
                    'amount' => Money::fromFils(Money::toFils($product->price) + Money::toFils($fee)),
                    'status' => $pending ? 'pending' : ($cancelled ? 'refunded' : 'paid'),
                    'stripe_session_id' => $session, 'expires_at' => $created->copy()->addMinutes(30),
                    'paid_at' => $pending ? null : $created, 'refunded_at' => $cancelled ? $finished : null,
                    'created_at' => $created, 'updated_at' => $cancelled ? $finished : $created,
                ]);
                if ($delivered) {
                    [$rating, $comment, $moderation, $reason] = $reviews[$i - 5];
                    DB::table('reviews')->insert([
                        'order_id' => $orderId, 'user_id' => $recipient->id, 'product_id' => $product->id,
                        'rating' => $rating, 'comment' => $comment, 'moderation_status' => $moderation,
                        'ai_flag_reason' => $reason, 'created_at' => $finished, 'updated_at' => $finished,
                    ]);
                }
            }
        });
    }
}
