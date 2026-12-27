<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\ToGiftDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ToGiftDemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_complete_demo_dataset_is_consistent_and_idempotent(): void
    {
        $hindUser = $this->account('hind_user', 'user');
        $hindVendor = $this->account('hind_vendor', 'vendor');
        $hindAdmin = $this->account('hind_admin', 'admin');
        $protected = [$hindUser->id, $hindUser->password, $hindUser->username, $hindUser->email, $hindUser->role,
            $hindVendor->id, $hindVendor->password, $hindVendor->username, $hindVendor->email, $hindVendor->role,
            $hindAdmin->id, $hindAdmin->password, $hindAdmin->username, $hindAdmin->email, $hindAdmin->role];

        app(ToGiftDemoSeeder::class)->run();
        $firstCounts = $this->counts();
        $firstStableState = [
            $hindUser->fresh()->updated_at?->toDateTimeString(),
            DB::table('categories')->where('slug', 'flowers-plants')->value('created_at'),
            DB::table('occasions')->where('slug', 'eid-al-fitr')->value('created_at'),
            DB::table('stores')->where('owner_id', $hindVendor->id)->value('subscription_ends_at'),
        ];
        app(ToGiftDemoSeeder::class)->run();

        $this->assertSame($firstCounts, $this->counts());
        $this->assertSame($firstStableState, [
            $hindUser->fresh()->updated_at?->toDateTimeString(),
            DB::table('categories')->where('slug', 'flowers-plants')->value('created_at'),
            DB::table('occasions')->where('slug', 'eid-al-fitr')->value('created_at'),
            DB::table('stores')->where('owner_id', $hindVendor->id)->value('subscription_ends_at'),
        ]);
        $this->assertSame(186, User::count());
        $this->assertSame(150, User::where('role', 'user')->count());
        $this->assertSame(35, User::where('role', 'vendor')->count());
        $this->assertSame(1, User::where('role', 'admin')->count());
        $this->assertSame(7, DB::table('categories')->where('is_active', true)->count());
        $this->assertSame(19, DB::table('categories')->count());
        $this->assertSame(20, DB::table('occasions')->where('is_personal', false)->count());
        $this->assertSame(8, DB::table('occasions')->where('is_personal', false)->where('is_active', true)->count());
        $this->assertSame(25, DB::table('occasions')->where('is_personal', true)->count());
        $this->assertSame(20, DB::table('stores')->where('status', 'approved')->count());
        $this->assertSame(15, DB::table('stores')->whereIn('status', ['pending', 'rejected', 'suspended'])->count());
        $this->assertSame(6, DB::table('stores')->where('status', 'pending')->count());
        $this->assertSame(4, DB::table('stores')->where('status', 'rejected')->count());
        $this->assertSame(5, DB::table('stores')->where('status', 'suspended')->count());
        $this->assertSame(240, DB::table('products')->count());
        $this->assertSame(1200, DB::table('follows')->count());
        $this->assertSame(220, DB::table('wishlist_collections')->count());
        $this->assertSame(1798, DB::table('wishlist_items')->count());
        $maxActiveWishes = DB::table('wishlist_items')->selectRaw('COUNT(*) as item_count')->whereNull('deleted_at')->whereNull('gifted_at')->groupBy('user_id')->orderByDesc('item_count')->value('item_count');
        $this->assertLessThanOrEqual(30, (int) $maxActiveWishes);
        $this->assertSame(280, DB::table('user_occasions')->count());
        $this->assertSame(850, DB::table('orders')->count());
        $this->assertSame(835, DB::table('payments')->where('type', 'gift')->count());
        $this->assertSame(0, DB::table('payments as p')->join('orders as o', 'o.id', '=', 'p.order_id')->where('p.type', 'gift')
            ->whereRaw('ABS(CAST(p.amount AS DECIMAL) - CAST(o.product_price AS DECIMAL) - CAST(o.delivery_fee AS DECIMAL)) > 0.0005')->count());
        $this->assertSame(350, DB::table('reviews')->count());
        $this->assertSame(45, DB::table('group_gifts')->count());
        $this->assertSame(10, DB::table('group_gifts')->where('status', 'funding')->count());
        $this->assertSame(20, DB::table('group_gifts')->where('status', 'cancelled')->count());
        $this->assertSame(180, DB::table('payments')->where('type', 'contribution')->count());
        $this->assertGreaterThan(0, DB::table('payments')->where('type', 'subscription')->count());
        $this->assertSame(600, DB::table('personal_messages')->count());
        $this->assertSame(250, DB::table('store_messages')->count());
        $this->assertSame(80, DB::table('gift_plans')->count());
        $this->assertSame(160, DB::table('ai_messages')->count());
        $this->assertSame(40, DB::table('ai_messages')->whereNotNull('thread_key')->distinct()->count('thread_key'));
        $this->assertSame(1500, DB::table('notifications')->count());
        $this->assertSame(0, DB::table('occasions')->where('is_personal', false)->whereNull('date')->count());
        $this->assertSame($protected, [
            $hindUser->fresh()->id, $hindUser->fresh()->password, $hindUser->fresh()->username, $hindUser->fresh()->email, $hindUser->fresh()->role,
            $hindVendor->fresh()->id, $hindVendor->fresh()->password, $hindVendor->fresh()->username, $hindVendor->fresh()->email, $hindVendor->fresh()->role,
            $hindAdmin->fresh()->id, $hindAdmin->fresh()->password, $hindAdmin->fresh()->username, $hindAdmin->fresh()->email, $hindAdmin->fresh()->role,
        ]);
        $this->assertSame(15, DB::table('group_gifts')->where('status', 'completed')->whereNotNull('completed_at')->count());
        $this->assertSame(15, DB::table('orders')->whereNotNull('group_gift_id')->where('status', 'delivered')->count());
        $this->assertSame(0, DB::table('reviews as r')->join('orders as o', 'o.id', '=', 'r.order_id')->where('o.status', '<>', 'delivered')->count());
        $this->assertSame(0, DB::table('orders')->where(function ($query): void {
            $query->whereNull('sender_id')->whereNull('group_gift_id')->orWhereNotNull('sender_id')->whereNotNull('group_gift_id');
        })->count());
        $this->assertSame(0, DB::table('orders as o')->leftJoin('users as s', 's.id', '=', 'o.sender_id')->join('users as r', 'r.id', '=', 'o.recipient_id')
            ->join('products as p', 'p.id', '=', 'o.product_id')->join('stores as st', 'st.id', '=', 'p.store_id')
            ->where(function ($query): void {
                $query->where(function ($individual): void { $individual->whereNotNull('o.sender_id')->whereColumn('o.created_at', '<', 's.created_at'); })
                    ->orWhereColumn('o.created_at', '<', 'r.created_at')->orWhereColumn('o.created_at', '<', 'p.created_at')->orWhereColumn('o.created_at', '<', 'st.created_at');
            })->count());
        $this->assertSame(0, DB::table('orders as o')->join('users as s', 's.id', '=', 'o.sender_id')->join('users as r', 'r.id', '=', 'o.recipient_id')
            ->join('products as p', 'p.id', '=', 'o.product_id')->join('stores as st', 'st.id', '=', 'p.store_id')
            ->whereColumn('o.created_at', '<', 's.created_at')->orWhereColumn('o.created_at', '<', 'r.created_at')->orWhereColumn('o.created_at', '<', 'p.created_at')->orWhereColumn('o.created_at', '<', 'st.created_at')->count());
        $this->assertSame(0, DB::table('gift_plans as g')->join('user_occasions as uo', 'uo.id', '=', 'g.user_occasion_id')->whereColumn('g.user_id', '<>', 'uo.user_id')->count());
        $this->assertSame(0, DB::table('products')->get()->filter(fn ($product) => ! is_file(public_path('images/'.$product->image_path)))->count());
        $this->assertSame(0, DB::table('users')->whereNotIn('wishlist_visibility', ['public', 'followers'])->count());
        foreach (DB::table('group_gifts')->where('status', 'completed')->get() as $completedGift) {
            $expectedFils = (int) round(((float) $completedGift->product_price + (float) $completedGift->delivery_fee) * 1000);
            $paidFils = (int) round((float) DB::table('payments')->where('type', 'contribution')->where('group_gift_id', $completedGift->id)->where('status', 'paid')->sum('amount') * 1000);
            $this->assertSame($expectedFils, $paidFils);
        }
        $this->assertSame(1, DB::table('products')->where('name', 'Blush Roses')->where('price', '22.000')->count());
    }

    private function account(string $username, string $role): User
    {
        $user = User::factory()->withDelivery()->create();
        $user->forceFill(['username' => $username, 'email' => $username.'@togift.test', 'role' => $role])->save();
        return $user;
    }

    private function counts(): array
    {
        return [
            User::count(), DB::table('categories')->count(), DB::table('occasions')->count(), DB::table('stores')->count(),
            DB::table('products')->count(), DB::table('follows')->count(), DB::table('user_occasions')->count(),
            DB::table('wishlist_collections')->count(), DB::table('wishlist_items')->count(), DB::table('orders')->count(),
            DB::table('payments')->count(), DB::table('reviews')->count(), DB::table('group_gifts')->count(),
            DB::table('personal_messages')->count(), DB::table('store_messages')->count(), DB::table('gift_plans')->count(),
            DB::table('ai_messages')->count(), DB::table('notifications')->count(),
        ];
    }
}
