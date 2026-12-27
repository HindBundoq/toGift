<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class PeopleSearch
{
    public function query(?User $viewer, string $term): Builder
    {
        $people = User::query()->where('role', 'user')->where('is_active', true)
            ->where(function ($query) use ($viewer) {
                $query->where('wishlist_visibility', 'public');
                if ($viewer) {
                    $query->orWhere('id', $viewer->id)
                        ->orWhereHas('followers', fn ($followers) => $followers->whereKey($viewer->id));
                }
            });

        // Match full names as well as usernames, escaping literal LIKE wildcards.
        $words = preg_split('/\s+/u', ltrim(trim($term), '@'), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        if ($words === []) {
            return $people->whereRaw('1 = 0');
        }
        foreach ($words as $word) {
            $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $word).'%';
            $people->where(fn ($query) => $query
                ->whereRaw("username LIKE ? ESCAPE '!'", [$pattern])
                ->orWhereRaw("first_name LIKE ? ESCAPE '!'", [$pattern])
                ->orWhereRaw("last_name LIKE ? ESCAPE '!'", [$pattern]));
        }

        return $people->orderBy('first_name')->orderBy('last_name')->orderBy('id');
    }
}
