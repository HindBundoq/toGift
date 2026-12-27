<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Collection;

class HomeFeaturedProducts
{
    public function forHomepage(int $limit = 4): Collection
    {
        $remaining = Product::available()
            ->with(['store', 'category'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        $selected = collect();
        $storeIds = [];
        $categoryIds = [];

        while ($selected->count() < $limit && $remaining->isNotEmpty()) {
            $bestIndex = null;
            $bestScore = -1;

            foreach ($remaining as $index => $product) {
                $score = (in_array($product->store_id, $storeIds, true) ? 0 : 2)
                    + (in_array($product->category_id, $categoryIds, true) ? 0 : 1);

                if ($score > $bestScore) {
                    $bestIndex = $index;
                    $bestScore = $score;
                }
            }

            $product = $remaining->get($bestIndex);
            $selected->push($product);
            $storeIds[] = $product->store_id;
            $categoryIds[] = $product->category_id;
            $remaining->forget($bestIndex);
        }

        return $selected->values();
    }
}
