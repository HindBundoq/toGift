<?php
namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\StatsService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, StatsService $stats): View
    {
        $store = $request->user()->store;
        abort_unless($store, 403);
        $range = $stats->range($request->string('range')->toString());
        $statistics = null;
        $recentOrders = collect();
        $stockCounts = ['healthy' => 0, 'low' => 0, 'out' => 0];
        $productCount = 0;
        $followers = 0;

        if ($store->isApproved()) {
            $statistics = $stats->forStore($store, $range);
            $recentOrders = Order::whereHas('product', function ($query) use ($store) {
                $query->where('store_id', $store->id);
            })->whereIn('status', ['paid', 'preparing', 'ready', 'out_for_delivery', 'delivered'])
                ->whereNotNull('paid_at')->with('product:id,name')->latest('paid_at')->limit(5)
                ->get(['id', 'product_id', 'product_price', 'status', 'paid_at']);
            $active = $store->products()->where('status', 'active');
            $stockCounts = [
                'healthy' => (clone $active)->where('stock', '>', 5)->count(),
                'low' => (clone $active)->whereBetween('stock', [1, 5])->count(),
                'out' => (clone $active)->where('stock', 0)->count(),
            ];
            $productCount = $store->products()->count();
            $followers = $store->followers()->count();
        }

        return view('pages.vendor.dashboard', [
            'store' => $store, 'range' => $range, 'stats' => $statistics,
            'recentOrders' => $recentOrders, 'lowStock' => $stockCounts['low'] + $stockCounts['out'],
            'stockCounts' => $stockCounts, 'productCount' => $productCount, 'followers' => $followers,
        ]);
    }
}
