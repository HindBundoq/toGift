<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Store;
use App\Models\StoreSustainabilityClaim;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SustainabilityController extends Controller
{
    public function update(Request $request, Store $store, StoreSustainabilityClaim $claim): RedirectResponse
    {
        abort_unless($claim->store_id === $store->id, 404);
        $data = $request->validate(['decision' => ['required', 'in:approve,reject']]);
        $approve = $data['decision'] === 'approve';
        abort_if($approve && ! $store->isApproved(), 403);

        $updated = $store->sustainabilityClaims()->whereKey($claim->id)
            ->whereIn('status', $approve ? ['pending'] : ['pending', 'approved'])
            ->update([
                'status' => $approve ? 'approved' : 'rejected',
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
            ]);

        if (! $updated) {
            return back()->with('error', __('This request has already been reviewed or withdrawn.'));
        }

        return back()->with('success', __('Sustainability badge updated.'));
    }
}
