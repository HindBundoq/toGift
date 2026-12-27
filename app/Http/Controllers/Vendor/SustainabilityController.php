<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\StoreSustainabilityClaim;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SustainabilityController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $store = $request->user()->store;
        abort_unless($store?->isApproved(), 403);

        $data = $request->validate([
            'badge' => ['required', Rule::in(array_keys(StoreSustainabilityClaim::BADGES))],
            'evidence' => ['required', 'string', 'min:10', 'max:2000'],
        ]);

        $claim = $store->sustainabilityClaims()->firstOrCreate(
            ['badge' => $data['badge']],
            ['evidence' => $data['evidence']],
        );

        if (! $claim->wasRecentlyCreated) {
            return back()->withErrors(['badge' => __('Withdraw the existing request before submitting a new one.')]);
        }

        return back()->with('success', __('Sustainability badge submitted for review.'));
    }

    public function destroy(Request $request, StoreSustainabilityClaim $claim): RedirectResponse
    {
        $store = $request->user()->store;
        abort_unless($store && $claim->store_id === $store->id, 404);

        $claim->delete();

        return back()->with('success', __('Sustainability request withdrawn.'));
    }
}
