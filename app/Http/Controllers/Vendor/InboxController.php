<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\Store;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InboxController extends Controller
{
    private function storeFor(Request $request): Store
    {
        $store = $request->user()->store;
        abort_unless($store?->isApproved() && $request->user()->is_active, 403);
        return $store;
    }

    private function thread(Store $store, User $customer)
    {
        abort_unless($customer->isPersonal() && $customer->is_active && $customer->id !== $store->owner_id, 404);
        $thread = DB::table('store_messages')->where('store_id', $store->id)->where('customer_id', $customer->id);
        abort_unless((clone $thread)->exists(), 404);
        return $thread;
    }

    public function index(Request $request, ?User $customer = null)
    {
        $store = $this->storeFor($request);
        $search = mb_substr(trim($request->string('q')->toString()), 0, 100);
        $query = $request->except('inbox_fragment');
        $latest = DB::table('store_messages')->where('store_id', $store->id)
            ->selectRaw('customer_id, MAX(id) as latest_id')->groupBy('customer_id');
        $threads = DB::table('users')->joinSub($latest, 'threads', 'users.id', '=', 'threads.customer_id')
            ->join('store_messages as latest', 'latest.id', '=', 'threads.latest_id')
            ->where('users.role', 'user')->where('users.is_active', true)->where('users.id', '!=', $store->owner_id)
            ->when($search !== '', fn ($builder) => $builder->where(function ($names) use ($search) {
                $names->where('users.first_name', 'like', '%'.$search.'%')
                    ->orWhere('users.last_name', 'like', '%'.$search.'%')
                    ->orWhereRaw("CONCAT(users.first_name, ' ', users.last_name) LIKE ?", ['%'.$search.'%']);
            }))
            ->select('users.id', 'users.first_name', 'users.last_name', 'latest.body', 'latest.created_at')
            ->orderByDesc('latest.id')->paginate(20)->appends($query);
        $unread = DB::table('store_messages')->where('store_id', $store->id)
            ->where('from_store', false)->whereNull('read_at')
            ->selectRaw('customer_id, COUNT(*) as total')->groupBy('customer_id')->pluck('total', 'customer_id');
        $history = null;

        if ($customer) {
            $thread = $this->thread($store, $customer);
            $history = (clone $thread)->orderByDesc('id')->paginate(50, ['*'], 'history')->appends($query);
            (clone $thread)->where('from_store', false)->whereNull('read_at')
                ->whereIn('id', $history->pluck('id'))->update(['read_at' => now()]);
            $unread->put($customer->id, (clone $thread)->where('from_store', false)->whereNull('read_at')->count());
        }

        $data = compact('store', 'customer', 'threads', 'unread', 'history', 'search');

        if ($request->boolean('inbox_fragment')) {
            return response()->json([
                'list' => view('pages.vendor._inbox-thread-list', $data)->render(),
                'messages' => $customer ? view('pages.vendor._inbox-messages', $data)->render() : null,
            ])->header('Cache-Control', 'private, no-store');
        }

        return view('pages.vendor.inbox', $data);
    }

    public function send(Request $request, User $customer)
    {
        $store = $this->storeFor($request);
        $this->thread($store, $customer);
        $data = $request->validate(['body' => 'required|string|max:2000']);
        DB::table('store_messages')->insert([
            'store_id' => $store->id,
            'customer_id' => $customer->id,
            'from_store' => true,
            'body' => $data['body'],
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->route('vendor.inbox', $customer);
    }
}
