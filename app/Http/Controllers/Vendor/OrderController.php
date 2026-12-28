<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\GiftService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

// Vendors see the product, order number, gift message and the recipient's first name only.
class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $store = $request->user()->store;
        $statuses = ['paid', 'preparing', 'ready', 'out_for_delivery', 'delivered', 'refunded'];
        $filters = $request->validate([
            'status' => ['nullable', Rule::in($statuses)],
            'q' => ['nullable', 'string', 'max:120'],
        ]);
        $status = $filters['status'] ?? '';
        $search = trim($filters['q'] ?? '');

        // Counts and results both use the same store-scoped, paid-order query.
        $base = Order::whereHas('product', fn ($q) => $q->where('store_id', $store->id))
            ->whereNotIn('status', ['pending_payment', 'cancelled']);
        $counts = (clone $base)->select('status')->selectRaw('COUNT(*) as total')
            ->groupBy('status')->pluck('total', 'status');

        $orders = $base
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($query) use ($search) {
                    $query->whereHas('product', fn ($product) => $product->where('name', 'like', '%'.$search.'%'));
                    if (preg_match('/^(?:WL-)?([0-9]+)$/i', $search, $matches)) {
                        $query->orWhere('id', (int) $matches[1]);
                    }
                });
            })
            ->with(['product', 'recipient:id,first_name'])
            ->latest('paid_at')->orderByDesc('id')->paginate(20)->withQueryString();

        return view('pages.vendor.orders', compact('store', 'orders', 'status', 'search', 'counts'));
    }

    public function update(Request $request, Order $order, GiftService $gifts): RedirectResponse
    {
        abort_unless($order->product->store_id === $request->user()->store->id, 403);

        $data = $request->validate(['status' => ['required', Rule::in(Order::VENDOR_STATUSES)]]);

        $allowed = ['paid' => 'preparing', 'preparing' => 'ready'];
        if (($allowed[$order->status] ?? null) !== $data['status']) {
            return back()->with('error', __('owner_operations.invalid_transition'));
        }

        $gifts->updateStatus($order, $data['status']);

        return back()->with('success', __('owner_operations.order_updated', ['number' => $order->number(), 'status' => __('owner.'.$data['status'])]));
    }
}
