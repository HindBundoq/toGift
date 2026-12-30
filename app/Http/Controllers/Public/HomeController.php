<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\GroupGift;
use App\Models\Store;
use App\Models\WishlistCollection;
use App\Models\WishlistItem;
use App\Services\HomeFeaturedProducts;
use App\Services\HomeOccasions;
use App\Services\PersonalHomeFeed;
use App\Services\PeopleRecommendations;
use App\Services\SmartRecommendations;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(Request $request, PersonalHomeFeed $feed, SmartRecommendations $recommendations, PeopleRecommendations $people, HomeOccasions $occasions, HomeFeaturedProducts $featuredProducts): View
    {
        $user = $request->user();
        $personal = $user?->isPersonal();

        return view('pages.public.home', [
            'recommendations' => $user?->isPersonal() ? $recommendations->for($user) : collect(),
            'suggestedPeople' => $user?->isPersonal() ? $people->for($user, 8) : collect(),
            'activity' => $user?->isPersonal() ? $feed->for($user) : null,
            'occasions' => $occasions->forToday(),
            'occasionFeature' => $occasions->promotion(),
            'featured' => $personal ? collect() : $featuredProducts->forHomepage(),
            'stores' => Store::selling()->withCount(['products' => fn ($q) => $q->available()])->latest('approved_at')->take(4)->get(),
            'homeStats' => $user === null ? [
                'Wishlists created' => WishlistCollection::count() + WishlistItem::whereNull('wishlist_collection_id')->distinct()->count('user_id'),
                'Wishes added' => WishlistItem::count(),
                'Wishes fulfilled' => WishlistItem::whereNotNull('gifted_at')->count(),
            ] : [],
            'groupGiftCount' => GroupGift::where('status', 'completed')->count(),
        ]);
    }
}

