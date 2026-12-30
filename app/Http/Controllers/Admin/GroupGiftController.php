<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GroupGift;
use App\Services\GroupGiftService;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GroupGiftController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->string('status')->toString();
        $search = trim($request->string('search')->toString());
        $archive = $request->query('view') === 'archive';
        $cutoff = now()->subDays(90);
        $archived = GroupGift::query()->where(function ($query) use ($cutoff) {
            $query->where(fn ($q) => $q->where('status', 'completed')->where('completed_at', '<=', $cutoff))
                ->orWhere(fn ($q) => $q->where('status', 'cancelled')->where('cancelled_at', '<=', $cutoff));
        });
        $current = GroupGift::query()->whereNotIn('id', (clone $archived)->select('id'));
        $query = $archive ? clone $archived : clone $current;

        return view('pages.admin.group-gifts', [
            'groupGifts' => $query->with(['wishlistItem.product', 'wishlistItem.user', 'creator'])
                ->withSum(['contributions as paid_amount' => fn ($q) => $q->where('status', 'paid')], 'amount')
                ->when(in_array($status, ['funding', 'completed', 'cancelled'], true), fn ($q) => $q->where('status', $status))
                ->when($search !== '', function ($q) use ($search) {
                    $q->where(function ($q) use ($search) {
                        $name = fn ($q) => $q->whereRaw("CONCAT(first_name, ' ', last_name) LIKE ?", ['%'.$search.'%']);
                        $q->whereHas('wishlistItem.product', fn ($q) => $q->where('name', 'like', '%'.$search.'%'))
                            ->orWhereHas('wishlistItem.user', $name)->orWhereHas('creator', $name);
                    });
                })
                ->orderByRaw("CASE WHEN status = 'funding' THEN 0 ELSE 1 END")
                ->latest()->paginate(20)->withQueryString(),
            'status' => $status, 'search' => $search, 'archive' => $archive,
            'currentCount' => $current->count(), 'archiveCount' => $archived->count(),
        ]);
    }

    public function show(GroupGift $groupGift): View
    {
        $groupGift->load(['wishlistItem.product', 'wishlistItem.user', 'creator', 'order', 'contributions']);

        return view('pages.admin.group-gift-show', compact('groupGift'));
    }

    public function cancel(GroupGift $groupGift, GroupGiftService $groupGifts, PaymentService $payments): RedirectResponse
    {
        $groupGifts->cancel($groupGift, 'admin', $payments);

        return back()->with('success', 'Group gift cancelled. Contributions are being refunded.');
    }
}
