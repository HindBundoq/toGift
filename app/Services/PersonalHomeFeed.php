<?php

namespace App\Services;

use App\Models\GroupGift;
use App\Models\Product;
use App\Models\User;
use App\Models\UserOccasion;
use App\Models\WishlistItem;
use App\Support\Money;

class PersonalHomeFeed
{
    public function for(User $user): array
    {
        $friendIds = $user->following()->where('users.is_active', true)->where('users.role', 'user')->pluck('users.id');

        $upcoming = UserOccasion::with(['occasion', 'user'])->whereIn('user_id', $friendIds)->whereIn('visibility', ['public', 'followers'])->get()
            ->map(fn ($uo) => ['uo' => $uo, 'next' => $uo->nextDate()])
            ->filter(fn ($o) => $o['next'] && $o['next']->lte(now()->addDays(60)))
            ->sortBy('next')->take(6)->values();

        // The feed contains followed people only; legacy private wishes remain hidden.
        $visible = fn ($query) => $query
            ->whereHas('user', fn ($owner) => $owner->whereIn('wishlist_visibility', ['public', 'followers']))
            ->where(fn ($q) => $q->whereNull('wishlist_collection_id')
                ->orWhereHas('collection', fn ($c) => $c->where(fn ($visibility) => $visibility
                    ->whereNull('visibility')->orWhereIn('visibility', ['public', 'followers']))));

        $soon = $upcoming->filter(fn ($entry) => $entry['next']->lte(now()->addDays(14)))
            ->pluck('uo.user_id')->unique()->values();
        $wishes = WishlistItem::active()->whereIn('user_id', $friendIds)
            ->where($visible)
            ->whereHas('product', fn ($q) => $q->available())
            ->whereDoesntHave('activeGroupGift')
            ->with(['user', 'product.store', 'product.category'])
            ->when($soon->isNotEmpty(), fn ($q) => $q->orderByRaw(
                'CASE WHEN user_id IN ('.implode(',', array_fill(0, $soon->count(), '?')).') THEN 0 ELSE 1 END',
                $soon->all()
            ))
            ->latest()->take(4)->get();

        $groupGifts = GroupGift::where('status', 'funding')->where('deadline_at', '>', now())
            ->whereHas('wishlistItem', fn ($q) => $q->active()->whereNull('deleted_at')->whereIn('user_id', $friendIds)->where($visible)->whereHas('product'))
            ->with(['wishlistItem.product', 'wishlistItem.user'])
            ->withSum(['contributions as paid_total' => fn ($q) => $q->where('status', 'paid')], 'amount')
            ->withSum(['contributions as held_total' => fn ($q) => $q->where('status', 'pending')->where('expires_at', '>', now())], 'amount')
            ->orderBy('deadline_at')->take(24)->get()
            ->map(function ($gift) {
                $target = $gift->targetFils();
                $paid = Money::toFils($gift->paid_total);
                $held = Money::toFils($gift->held_total);

                return [
                    'gift' => $gift,
                    'target' => $target,
                    'paid' => $paid,
                    'percent' => $target > 0 ? min(100, max(0, (int) floor($paid * 100 / $target))) : 0,
                    'remaining' => max(0, $target - $paid),
                    'canContribute' => $target > $paid + $held,
                ];
            })->sortByDesc('percent')->take(2)->values();

        $followingProducts = Product::available()
            ->whereIn('store_id', $user->followedStores()->pluck('stores.id'))
            ->with(['store', 'category'])->latest()->take(4)->get();
        $suggestions = Product::available()->with(['store', 'category'])
            ->whereNotIn('id', $user->wishlistItems()->active()->select('product_id'))
            ->whereNotIn('id', $followingProducts->pluck('id'))->latest()->take(4)->get();

        return [
            'upcoming' => $upcoming,
            'wishes' => $wishes,
            'groupGifts' => $groupGifts,
            'followingProducts' => $followingProducts,
            'suggestions' => $suggestions,
            'friendCount' => $friendIds->count(),
            'wishCount' => $user->wishlistItems()->active()->count(),
        ];
    }
}
