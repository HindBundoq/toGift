<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Occasion;
use App\Models\Product;
use App\Models\Store;
use App\Services\HomeOccasions;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OccasionController extends Controller
{
    public function index(Request $request, HomeOccasions $homeOccasions): View
    {
        $seasons = config('occasions.featured');
        $occasions = Occasion::active()->public()->whereIn('slug', $seasons)->get();
        $public = $occasions->where('is_personal', false)
            ->sortBy('name')
            ->sortBy(function (Occasion $occasion) use ($seasons) {
                $priority = array_search($occasion->slug, $seasons, true);

                return $priority === false ? count($seasons) : $priority;
            })
            ->values();

        $filter = $request->validate(['season' => ['nullable', 'string', 'max:80']]);
        // A deliberate card choice is always browsable, even outside its shopping window.
        $selected = $public->firstWhere('slug', $filter['season'] ?? null)
            ?? $homeOccasions->inSeason($public)->first();
        $gifts = collect();
        $stores = collect();

        if ($selected) {
            $gifts = $selected->products()->available()->with(['store', 'category'])
                ->latest('products.created_at')->take(4)->get();

            $matchingProducts = fn ($query) => $query->available()
                ->whereHas('occasions', fn ($occasion) => $occasion->whereKey($selected->id));

            $stores = Store::selling()->withPublicRating()->whereHas('products', $matchingProducts)
                ->withCount(['products' => $matchingProducts])
                ->orderByDesc('products_count')->take(4)->get();
        }

        return view('pages.public.occasions', [
            'public' => $public,
            'selected' => $selected,
            'gifts' => $gifts,
            'stores' => $stores,
            'wishedIds' => $request->user()?->isPersonal()
                ? $request->user()->wishlistItems()->active()->whereIn('product_id', $gifts->pluck('id'))->pluck('product_id')->all()
                : [],
        ]);
    }
}
