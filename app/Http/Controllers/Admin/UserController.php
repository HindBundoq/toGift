<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $search = $request->string('q')->toString();
        $status = $request->string('status')->toString();

        $segment = $request->string('segment')->toString();
        $sort = $request->string('sort')->toString();
        $paid = fn ($q) => $q->where('status', 'paid')->whereIn('type', ['gift', 'contribution']);
        $orders = fn ($q) => $q->whereNull('group_gift_id')->whereIn('status', ['paid', 'preparing', 'ready', 'out_for_delivery', 'delivered']);
        $accountId = $request->integer('account');
        if ($accountId > 0) {
            return redirect()->route('admin.users.show', $accountId);
        }
        $users = $this->withInsights(User::where('role', 'user'))
            ->when($search, fn ($q) => $q->where(fn ($w) => $w->where('email', 'like', "%{$search}%")
                ->orWhere('username', 'like', "%{$search}%")->orWhere('first_name', 'like', "%{$search}%")->orWhere('last_name', 'like', "%{$search}%")))
            ->when(in_array($status, ['active', 'suspended'], true), fn ($q) => $q->where('is_active', $status === 'active'));

        match ($segment) {
            'repeat' => $users->whereHas('sentOrders', $orders, '>=', 2),
            'never' => $users->whereDoesntHave('payments', $paid),
            'new' => $users->where('created_at', '>=', now()->subDays(30)),
            default => null,
        };
        match ($sort) {
            'spent' => $users->orderByDesc('total_spent'),
            'orders' => $users->orderByDesc('orders_count'),
            'followers' => $users->orderByDesc('followers_count'),
            default => $users->latest(),
        };

        return view('pages.admin.users', [
            'users' => $users->orderByDesc('id')->paginate(20)->withQueryString(),
            'accountId' => $accountId, 'search' => $search, 'status' => $status, 'segment' => $segment, 'sort' => $sort,
        ]);
    }

    public function show(Request $request, User $user): View
    {
        abort_unless($user->isPersonal(), 403);
        $user = $this->withInsights(User::query())->findOrFail($user->id);

        return view('pages.admin.user-show', [
            'u' => $user,
            'filters' => $request->only(['q', 'status', 'segment', 'sort', 'page']),
        ]);
    }

    private function withInsights(\Illuminate\Database\Eloquent\Builder $query): \Illuminate\Database\Eloquent\Builder
    {
        $paid = fn ($q) => $q->where('status', 'paid')->whereIn('type', ['gift', 'contribution']);
        $orders = fn ($q) => $q->whereNull('group_gift_id')->whereIn('status', ['paid', 'preparing', 'ready', 'out_for_delivery', 'delivered']);

        return $query
            ->withCount(['followers', 'following', 'reviews', 'wishlistItems' => fn ($q) => $q->active(), 'sentOrders as orders_count' => $orders])
            ->withSum(['payments as total_spent' => $paid], 'amount')
            ->withCount(['payments as group_gifts_count' => fn ($q) => $q->where('type', 'contribution')->where('status', 'paid')->select(\Illuminate\Support\Facades\DB::raw('count(distinct group_gift_id)'))]);
    }

    public function toggle(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->role === 'user', 403);

        $request->validate(['action' => 'required|in:suspend,restore']);
        $suspend = $request->input('action') === 'suspend';
        if ($suspend) {
            $request->validate(['reason' => 'required|string|max:500']);
        }

        if ($user->is_active === ! $suspend) {
            return back();
        }

        $user->is_active = ! $suspend;
        $user->save();

        \Illuminate\Support\Facades\Log::notice('Customer account status changed', [
            'admin_id' => $request->user()->id,
            'user_id' => $user->id,
            'action' => $request->input('action'),
            'reason' => $suspend ? $request->input('reason') : null,
        ]);

        return back()->with('success', $user->is_active ? __('admin_users.restored') : __('admin_users.suspended'));
    }
}
