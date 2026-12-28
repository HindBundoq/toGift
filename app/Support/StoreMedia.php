<?php

namespace App\Support;

use App\Models\Store;

class StoreMedia
{
    public static function logo(Store $store): ?string
    {
        return ImageStore::url($store->logo_path)
            ?? self::asset('images/stores/logos/'.$store->slug.'.webp');
    }

    public static function cover(Store $store): ?string
    {
        return ImageStore::url($store->cover_path)
            ?? self::asset('images/stores/covers/'.$store->slug.'.webp')
            ?? self::asset('images/home-v2/tiles/store-'.$store->slug.'.webp');
    }

    private static function asset(string $path): ?string
    {
        return is_file(public_path($path)) ? asset($path) : null;
    }
}
