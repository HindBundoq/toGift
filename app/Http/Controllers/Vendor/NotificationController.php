<?php
namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Notifications\{StoreStatusChanged, SubscriptionRenewed, SubscriptionExpiring, VendorActivity};

class NotificationController extends Controller
{
    public static function query($user)
    {
        return $user->notifications()->whereIn('type', [StoreStatusChanged::class, SubscriptionRenewed::class, SubscriptionExpiring::class, VendorActivity::class]);
    }

    public function index(Request $request)
    {
        $store = $request->user()->store;
        $query = self::query($request->user());
        $notifications = $query->when($request->query('filter') === 'unread', fn ($q) => $q->whereNull('read_at'))->paginate(20)->withQueryString();
        return view('pages.vendor.notifications', compact('store', 'notifications'));
    }

    public function open(Request $request, string $id)
    {
        $notification = self::query($request->user())->findOrFail($id);
        $notification->markAsRead();
        $store = $request->user()->store;
        if ($notification->type === VendorActivity::class && $store->isApproved()) {
            if (($notification->data['icon'] ?? '') === 'gift' && isset($notification->data['product_id'])) {
                $product = $store->products()->find($notification->data['product_id']);
                if ($product) {
                    return redirect()->route('vendor.products.edit', $product);
                }
            }
            return redirect()->route(match ($notification->data['icon'] ?? '') {
                'chat-dots' => 'vendor.inbox',
                'gift' => 'vendor.products.index',
                default => 'vendor.orders.index',
            });
        }
        return redirect()->route(in_array($notification->type, [SubscriptionRenewed::class, SubscriptionExpiring::class], true) ? 'vendor.subscription' : 'vendor.dashboard');
    }

    public function readAll(Request $request)
    {
        self::query($request->user())->whereNull('read_at')->update(['read_at' => now()]);
        return back();
    }
}
