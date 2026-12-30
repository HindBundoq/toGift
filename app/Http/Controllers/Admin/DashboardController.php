<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Review;
use App\Models\Store;
use App\Services\StatsService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, StatsService $stats): View
    {
        $range = $stats->range($request->string('range')->toString());

        $overview = $stats->forAdmin($range);
        $pendingStores = Store::where('status', 'pending');

        return view('pages.admin.dashboard', [
            'range' => $range,
            'stats' => $overview,
            'pendingStoreCount' => (clone $pendingStores)->count(),
            'pendingStores' => $pendingStores->with('owner')->latest()->take(5)->get(),
            'readyOrders' => Order::where('status', 'ready')->count(),
            'outForDelivery' => Order::where('status', 'out_for_delivery')->count(),
            'flaggedReviews' => Review::where('moderation_status', 'flagged')->count(),
        ]);
    }
}
