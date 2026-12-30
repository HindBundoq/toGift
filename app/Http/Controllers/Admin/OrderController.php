<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Store;
use App\Services\GiftService;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

// toGift coordinates delivery, so admins move orders out for delivery and mark them delivered.
class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(['paid', 'preparing', 'ready', 'out_for_delivery', 'delivered', 'cancelled', 'refunded'])],
            'view' => ['nullable', Rule::in(['current', 'archive'])],
            'search' => ['nullable', 'string', 'max:100'],
            'sender_id' => ['nullable', 'integer', 'min:1'],
            'store' => ['nullable', 'integer', 'min:1'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', Rule::when($request->filled('from'), 'after_or_equal:from')],
            'type' => ['nullable', Rule::in(['individual', 'group'])],
        ]);
        $archive = ($filters['view'] ?? '') === 'archive';
        $base = Order::query()->where('status', '!=', 'pending_payment')
            ->when($filters['sender_id'] ?? null, fn ($q, $id) => $q->where('sender_id', $id));
        $orders = (clone $base)->with(['product.store', 'recipient', 'sender']);
        $archive ? $orders->archived() : $orders->current();

        $orders->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($filters['store'] ?? null, fn ($q, $store) => $q->whereHas('product', fn ($p) => $p->where('store_id', $store)))
            ->when($filters['from'] ?? null, fn ($q, $date) => $q->whereDate('created_at', '>=', $date))
            ->when($filters['to'] ?? null, fn ($q, $date) => $q->whereDate('created_at', '<=', $date))
            ->when($filters['type'] ?? null, fn ($q, $type) => $type === 'group' ? $q->whereNotNull('group_gift_id') : $q->whereNull('group_gift_id'));

        if ($search = trim($filters['search'] ?? '')) {
            $orders->where(function ($q) use ($search) {
                if (preg_match('/^(?:WL-)?([0-9]+)$/i', $search, $matches)) {
                    $q->where('id', (int) $matches[1]);
                } else {
                    foreach (['sender', 'recipient'] as $relation) {
                        $q->orWhereHas($relation, fn ($u) => $u->whereRaw("CONCAT(first_name, ' ', last_name) LIKE ?", ['%'.$search.'%']));
                    }
                }
            });
        }

        return view('pages.admin.orders.index', [
            'orders' => $orders->latest()->orderByDesc('id')->paginate(20)->onEachSide(1)->withQueryString(),
            'archive' => $archive,
            'filters' => $filters,
            'stores' => Store::orderBy('name')->get(['id', 'name']),
            'currentCount' => (clone $base)->current()->count(),
            'archiveCount' => (clone $base)->archived()->count(),
        ]);
    }

    public function show(Order $order): View
    {
        return view('pages.admin.orders.show', [
            'archive' => Order::whereKey($order->id)->archived()->exists(),
            'order' => $order->load(['product.store', 'recipient', 'sender', 'groupGift', 'payments.user']),
        ]);
    }

    public function status(Request $request, Order $order, GiftService $gifts): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(Order::ADMIN_STATUSES)]]);

        $allowed = ['ready' => 'out_for_delivery', 'out_for_delivery' => 'delivered'];
        if (($allowed[$order->status] ?? null) !== $data['status']) {
            return back()->with('error', 'The store must mark the gift ready before it can go out for delivery.');
        }

        $gifts->updateStatus($order, $data['status']);

        return back()->with('success', "Order {$order->number()} updated.");
    }

    public function cancel(Order $order, GiftService $gifts, PaymentService $payments): RedirectResponse
    {
        $gifts->cancel($order, $payments);

        return back()->with('success', "Order {$order->number()} was cancelled and refunded.");
    }
}
