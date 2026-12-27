<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Collection;

class PeopleRecommendations
{
    public function for(User $user): Collection
    {
        $followedIds = $user->following()->pluck('users.id');
        $eligibleFollowedIds = $user->following()
            ->where('users.role', 'user')
            ->where('users.is_active', true)
            ->pluck('users.id');

        $recommendations = User::query()
            ->select('id', 'first_name', 'last_name', 'username', 'avatar_path')
            ->where('role', 'user')
            ->where('is_active', true)
            ->where('wishlist_visibility', 'public')
            ->whereKeyNot($user->id)
            ->whereNotIn('id', $followedIds);

        $mutualFollowers = fn ($query) => $query
            ->whereIn('id', $eligibleFollowedIds)
            ->where('users.role', 'user')
            ->where('users.is_active', true);

        $recommendations
            ->withCount(['followers as mutual_followers_count' => $mutualFollowers])
            ->with(['followers' => fn ($query) => $mutualFollowers($query)
                ->select('users.id', 'users.first_name', 'users.last_name')])
            ->orderByDesc('mutual_followers_count');

        return $recommendations
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->limit(4)
            ->get();
    }
}
