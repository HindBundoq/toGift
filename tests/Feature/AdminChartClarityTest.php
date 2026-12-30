<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\StatsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminChartClarityTest extends TestCase
{
    use RefreshDatabase;

    private function paidGift(Product $product): void
    {
        $recipient = $this->person();
        $sender = $this->person();

        $order = new Order([
            'recipient_id' => $recipient->id,
            'product_id' => $product->id,
            'product_price' => $product->price,
            'delivery_fee' => config('wishly.delivery_fee'),
            'delivery_phone' => $recipient->phone,
            'delivery_governorate' => $recipient->governorate,
            'delivery_address' => $recipient->address,
        ]);

        $order->forceFill(['sender_id' => $sender->id, 'status' => 'paid', 'paid_at' => now()])->save();
    }

    public function test_inactive_categories_are_excluded_from_chart_but_not_paid_totals(): void
    {
        $active = $this->product();
        $inactive = $this->product();
        $legacy = Category::create(['name' => 'Archived gifts', 'slug' => 'archived-gifts', 'is_active' => false]);
        $inactive->forceFill(['category_id' => $legacy->id])->save();
        $this->paidGift($active);
        $this->paidGift($inactive);

        $service = app(StatsService::class);
        $stats = $service->forAdmin($service->range('30d'));

        $this->assertSame(['Gifts'], $stats['categories']->pluck('name')->all());
        $this->assertSame(1, $stats['categories']->sum('count'));
        $this->assertSame(1, $stats['categoryExcludedCount']);
        $this->assertSame(2, array_sum($stats['activity']['values']));
        $this->assertSame(2, array_sum($stats['series']['individual']['values']));
        $this->assertSame(2, array_sum($stats['activityIndividual']['values']));
        $this->assertSame(0, array_sum($stats['activityGroup']['values']));
        $this->assertCount(5, $stats['activity']['labels']);
    }

    public function test_activity_buckets_stay_consistent_across_date_ranges(): void
    {
        $service = app(StatsService::class);

        foreach (['7d' => 7, '30d' => 5, '90d' => 7, '12m' => 12] as $key => $expected) {
            $stats = $service->forAdmin($service->range($key));
            $this->assertCount($expected, $stats['activity']['labels']);
            $this->assertCount($expected, $stats['activity']['values']);
            $this->assertSame(0, array_sum($stats['activity']['values']));
        }
    }
    public function test_admin_reports_render_and_top_gifts_link_to_listed_products(): void
    {
        $this->withoutVite();
        $product = $this->product();
        $this->paidGift($product);

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.dashboard', ['range' => '30d']))
            ->assertOk()
            ->assertSee('data-admin-report', false)
            ->assertSee('admin-column-plot', false)
            ->assertSee('value="chart"', false)
            ->assertDontSee('data-chart="line"', false)
            ->assertSee('data-admin-export', false)
            ->assertSee('data-admin-workbook', false)
            ->assertDontSee('data-report-export', false)
            ->assertSee('data-report-pagination', false)
            ->assertSee(route('products.show', $product), false);
    }
}
