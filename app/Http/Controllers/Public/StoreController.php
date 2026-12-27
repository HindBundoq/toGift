<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Store;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StoreController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:80'],
            'governorate' => ['nullable', Rule::in(config('wishly.governorates'))],
            'category' => ['nullable', 'string', 'max:80', Rule::exists('categories', 'slug')->where('is_active', true)],
        ]);

        $stores = Store::selling()->withPublicRating()
            ->with('approvedSustainabilityClaims:id,store_id,badge')
            ->withCount(['products' => fn ($query) => $query->available()])
            ->when($filters['q'] ?? null, fn ($query, $term) => $query->where(fn ($search) => $search
                ->where('name', 'like', "%{$term}%")
                ->orWhere('description', 'like', "%{$term}%")))
            ->when($filters['governorate'] ?? null, fn ($query, $governorate) => $query->where('governorate', $governorate))
            ->when($filters['category'] ?? null, fn ($query, $slug) => $query->whereHas('products', fn ($products) => $products->available()
                ->whereHas('category', fn ($category) => $category->where('slug', $slug))))
            ->orderBy('name')->orderBy('id')->paginate(12)->withQueryString();

        return view('pages.public.stores.index', [
            'stores' => $stores,
            'filters' => $filters,
            'categories' => Category::active()->orderBy('name')->get(),
        ]);
    }

    public function show(Request $request, Store $store): View
    {
        abort_unless($store->isApproved(), 404);

        $store->loadAvg('approvedReviews as profile_rating', 'rating')
            ->loadCount(['approvedReviews as profile_review_count', 'followers'])
            ->load('approvedSustainabilityClaims:id,store_id,badge');

        $viewer = $request->user();
        $isFollowing = $viewer?->isPersonal() && $viewer->is_active
            && $viewer->followedStores()->whereKey($store->id)->exists();

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:80'],
            'sort' => ['nullable', 'in:newest,price_asc,price_desc'],
        ]);

        $products = $store->canSell()
            ? $store->products()->available()->with(['store', 'category'])
                ->withAvg('approvedReviews as rating', 'rating')->withCount('approvedReviews')
                ->when($filters['q'] ?? null, fn ($query, $term) => $query->where(fn ($search) => $search
                    ->where('name', 'like', "%{$term}%")->orWhere('description', 'like', "%{$term}%")))
                ->when(($filters['sort'] ?? '') === 'price_asc', fn ($query) => $query->orderBy('price'))
                ->when(($filters['sort'] ?? '') === 'price_desc', fn ($query) => $query->orderByDesc('price'))
                ->latest()->paginate(12)->withQueryString()
            : collect();

        $wishedIds = $request->user()?->isPersonal()
            ? $request->user()->wishlistItems()->active()->whereIn('product_id', $products->pluck('id'))->pluck('product_id')->all()
            : [];

        return view('pages.public.stores.show', compact('store', 'products', 'filters', 'wishedIds', 'isFollowing'));
    }
}
