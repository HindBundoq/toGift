<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Store;
use App\Services\StoreService;
use App\Services\StatsService;
use Illuminate\Support\Str;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StoreController extends Controller
{
    public function __construct(private StoreService $stores) {}

    public function index(Request $request): View
    {
        $statuses = ['pending', 'approved', 'rejected', 'suspended'];
        $status = $request->string('status')->toString();
        $status = in_array($status, $statuses, true) ? $status : '';
        $search = Str::limit(trim($request->string('q')->toString()), 100, '');
        $governorate = $request->string('governorate')->toString();
        $subscription = $request->string('subscription')->toString();
        $subscription = in_array($subscription, ['active', 'expired', 'not_started'], true) ? $subscription : '';
        $sort = $request->string('sort')->toString();
        $sort = in_array($sort, ['review', 'newest', 'oldest', 'name'], true) ? $sort : 'review';

        $query = Store::with('owner')->withCount('products')
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->when($governorate !== '', fn ($q) => $q->where('governorate', $governorate));

        foreach (preg_split('/\s+/u', $search, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $term) {
            $like = '%'.$term.'%';
            $query->where(fn ($q) => $q->where('name', 'like', $like)
                ->orWhere('slug', 'like', $like)
                ->orWhereHas('owner', fn ($owner) => $owner->where('first_name', 'like', $like)
                    ->orWhere('last_name', 'like', $like)->orWhere('email', 'like', $like)));
        }

        match ($subscription) {
            'active' => $query->where('subscription_ends_at', '>', now()),
            'expired' => $query->where('subscription_ends_at', '<=', now()),
            'not_started' => $query->whereNull('subscription_ends_at'),
            default => null,
        };

        match ($sort) {
            'newest' => $query->latest(),
            'oldest' => $query->oldest(),
            'name' => $query->orderBy('name'),
            default => $query->orderByRaw("status = 'pending' desc")->latest(),
        };

        $counts = Store::query()->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('pages.admin.stores.index', [
            'stores' => $query->orderBy('id')->paginate(20)->withQueryString(),
            'counts' => $counts,
            'status' => $status,
            'search' => $search,
            'governorate' => $governorate,
            'governorates' => Store::query()->whereNotNull('governorate')->distinct()->orderBy('governorate')->pluck('governorate'),
            'subscription' => $subscription,
            'sort' => $sort,
        ]);
    }

    public function show(Request $request, Store $store, StatsService $stats): View
    {
        $range = $stats->range($request->string('range')->toString());

        return view('pages.admin.stores.show', [
            'store' => $store->load(['owner', 'sustainabilityClaims'])->loadCount(['products', 'products as blocked_products_count' => fn ($query) => $query->where('status', 'blocked')]),
            'range' => $range,
            'insights' => $stats->forStore($store, $range),
            'documentAvailable' => $this->hasDocument($store),
            'detailsComplete' => $this->hasRequiredDetails($store),
        ]);
    }

    // Verification documents live on the private disk and are only streamed to admins.
    public function document(Store $store): StreamedResponse
    {
        abort_unless($store->document_path && Storage::disk('local')->exists($store->document_path), 404);

        return Storage::disk('local')->download($store->document_path, 'store-'.$store->id.'-document.'.pathinfo($store->document_path, PATHINFO_EXTENSION));
    }

    private function hasDocument(Store $store): bool
    {
        return filled($store->document_path) && Storage::disk('local')->exists($store->document_path);
    }

    private function hasRequiredDetails(Store $store): bool
    {
        return filled($store->name) && filled($store->owner?->full_name) && filled($store->owner?->email)
            && preg_match('/^\+?[0-9 ]{7,20}$/', (string) $store->phone)
            && in_array($store->governorate, config('wishly.governorates', []), true)
            && filled($store->address);
    }

    private function requireStatus(Store $store, array $allowed): void
    {
        if (! in_array($store->status, $allowed, true)) {
            throw ValidationException::withMessages(['decision' => __('admin_stores.invalid_transition')]);
        }
    }

    public function approve(Request $request, Store $store): RedirectResponse
    {
        DB::transaction(function () use ($request, $store) {
            $store = Store::whereKey($store->id)->lockForUpdate()->firstOrFail();
            $this->requireStatus($store, ['pending', 'suspended']);

            // Existing stores can be reinstated without retroactively requiring a new document.
            if ($store->status === 'pending' || $store->approved_at === null) {
                if (! $this->hasDocument($store) || ! $this->hasRequiredDetails($store)) {
                    throw ValidationException::withMessages(['decision' => __('admin_stores.approve_blocked')]);
                }

                $request->validate([
                    'review_details' => ['accepted'],
                    'review_document' => ['accepted'],
                    'review_activity' => ['accepted'],
                ], ['accepted' => __('admin_stores.check_required')]);
            } else {
                $request->validate(['review_reinstate' => ['accepted']], [
                    'accepted' => __('admin_stores.check_required'),
                ]);
            }

            $this->stores->approve($store);
        });

        return back()->with('success', __('admin_stores.approved_success'));
    }

    private function decisionReason(Request $request, array $codes): string
    {
        $data = $request->validate([
            'reason_code' => ['nullable', Rule::in($codes)],
            'rejection_reason' => ['nullable', 'required_without:reason_code', 'required_if:reason_code,other', 'string', 'max:500'],
        ]);

        $code = $data['reason_code'] ?? null;
        $notes = trim($data['rejection_reason'] ?? '');

        // Keep an actionable, human-readable snapshot using the existing reason column.
        $reason = $code && $code !== 'other' ? __('admin_stores.feedback.'.$code) : '';
        $reason = implode("\n", array_filter([$reason, $notes], fn ($part) => $part !== ''));
        if ($reason === '' || Str::length($reason) > 500) {
            throw ValidationException::withMessages(['rejection_reason' => __('admin_stores.reason_length')]);
        }

        return $reason;
    }

    public function reject(Request $request, Store $store): RedirectResponse
    {
        $reason = $this->decisionReason($request, ['missing_document', 'invalid_document', 'incorrect_details', 'activity_mismatch', 'other']);
        DB::transaction(function () use ($store, $reason) {
            $store = Store::whereKey($store->id)->lockForUpdate()->firstOrFail();
            $this->requireStatus($store, ['pending']);
            $this->stores->reject($store, $reason);
        });

        return back()->with('success', __('admin_stores.rejected_success'));
    }

    public function suspend(Request $request, Store $store): RedirectResponse
    {
        $reason = $this->decisionReason($request, ['policy', 'fulfilment', 'verification', 'other']);
        DB::transaction(function () use ($store, $reason) {
            $store = Store::whereKey($store->id)->lockForUpdate()->firstOrFail();
            $this->requireStatus($store, ['approved']);
            $this->stores->suspend($store, $reason);
        });

        return back()->with('success', __('admin_stores.suspended_success'));
    }
}
