<?php

namespace App\Services;

use App\Models\GroupGift;
use App\Models\Product;
use App\Models\User;
use App\Models\UserOccasion;
use App\Models\WishlistItem;

class PersonalHomeFeed
{
    public function for(User $user): array
    {
        $friendIds = $user->following()->where('users.is_active', true)->where('users.role', 'user')->pluck('users.id');

        $upcoming = UserOccasion::with(['occasion', 'user'])->whereIn('user_id', $friendIds)->whereIn('visibility', ['public', 'followers'])->get()
            ->map(fn ($uo) => ['uo' => $uo, 'next' => $uo->nextDate()])
            ->filter(fn ($o) => $o['next'] && $o['next']->lte(now()->addDays(60)))
            ->sortBy('next')->take(6)->values();

        // All selected people are followed; inherited lists still use their owner's visibility.
        $visible = fn ($query) => $query->where(function ($q) {
            $q->whereHas('collection', fn ($c) => $c->whereIn('visibility', ['public', 'followers']))
                ->orWhere(fn ($inherited) => $inherited
                    ->where(fn ($list) => $list->whereNull('wishlist_collection_id')->orWhereHas('collection', fn ($c) => $c->whereNull('visibility')))
                    ->whereHas('user', fn ($owner) => $owner->whereIn('wishlist_visibility', ['public', 'followers'])));
        });

        $wishes = WishlistItem::active()->whereIn('user_id', $friendIds)
            ->where($visible)
            ->with(['user', 'product.store', 'product.category', 'activeGroupGift'])->latest()->take(4)->get();

        $groupGifts = GroupGift::where('status', 'funding')
            ->whereHas('wishlistItem', fn ($q) => $q->whereIn('user_id', $friendIds)->where($visible))
            ->with(['wishlistItem.product', 'wishlistItem.user'])->latest()->take(4)->get();

        return [
            'upcoming' => $upcoming,
            'wishes' => $wishes,
            'groupGifts' => $groupGifts,
            'suggestions' => Product::available()->with('store')->inRandomOrder()->take(4)->get(),
            'friendCount' => $friendIds->count(),
        ];
    }
}
