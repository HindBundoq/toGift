<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Store;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StoreFollowController extends Controller
{
    public function store(Request $request, Store $store): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->isPersonal() && $user->is_active && $store->owner_id !== $user->id, 403);
        abort_unless($store->isApproved(), 404);

        // The composite key and insertOrIgnore make repeated clicks safe.
        DB::table('store_followers')->insertOrIgnore([
            'store_id' => $store->id,
            'user_id' => $user->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->route('stores.show', $store);
    }

    public function destroy(Request $request, Store $store): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->isPersonal() && $user->is_active, 403);
        abort_unless($store->isApproved(), 404);

        $user->followedStores()->detach($store->id);

        return redirect()->route('stores.show', $store);
    }
}
