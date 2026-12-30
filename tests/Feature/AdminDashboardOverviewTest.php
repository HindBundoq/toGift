<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardOverviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_overview_counts_all_pending_stores_and_limits_only_the_preview(): void
    {
        $this->withoutVite();

        for ($i = 0; $i < 6; $i++) {
            $this->product()->store->forceFill(['status' => 'pending'])->save();
        }

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.dashboard', ['range' => '7d']))
            ->assertOk()
            ->assertViewHas('pendingStoreCount', 6)
            ->assertViewHas('pendingStores', fn ($stores) => $stores->count() === 5)
            ->assertViewHas('range', fn ($range) => $range['key'] === '7d')
            ->assertViewHas('readyOrders', 0)
            ->assertSee('data-admin-count="pending">6', false)
            ->assertSee(route('admin.orders.index', ['status' => 'ready']), false);
    }

    public function test_overview_supports_arabic(): void
    {
        $this->withoutVite();
        $this->actingAs(User::factory()->admin()->create())
            ->withSession(['locale' => 'ar'])
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('<html lang="ar" dir="rtl">', false)
            ->assertSee('تحتاج إلى إجراء')
            ->assertSee('حساب الإدارة');
    }

    public function test_admin_account_menu_has_settings_and_sign_out(): void
    {
        $this->withoutVite();
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('data-admin-account', false)
            ->assertSee('data-admin-sign-out', false)
            ->assertSee($admin->email)
            ->assertSee(route('profile.edit'), false)
            ->assertSee(route('logout'), false);
        $this->post(route('logout'))->assertRedirect(route('admin.login'));
        $this->assertGuest();
    }
}
