@props(['product'])
@php
    $photos = [
        'Minimalist Chain Bracelet' => 'bracelet',
        'Woven Wall Hanging' => 'woven',
        'Storytime Puppet Pair' => 'puppet',
        'Reading Notes Journal' => 'journal',
    ];
    // Match the three known edition suffixes from ToGiftDemoSeeder.
    $baseName = preg_replace('/ — (Signature Edition|Celebration Set|Jordanian Maker Edition)$/u', '', $product->name);
    $path = $product->image_path;
    // Extra photos depict the named demo products only, never a real seller's uploads.
    if ($path && str_starts_with($path, 'demo/products/')) {
        $photos += [
            'Chocolate Moments' => 'chocolate-moments',
            'Dark Chocolate Olive Branches' => 'dark-chocolate',
            'Terracotta Table Planter' => 'terracotta-planter',
            'Olive Canvas Weekend Bag' => 'weekend-bag',
            'Cozy Home Gift Box' => 'cozy-home',
            'Handmade Olive Wood Bowl' => 'olive-bowl',
            'Olive Branch Pendant' => 'olive-pendant',
            'Olive Grove Notebook' => 'olive-notebook',
        ];
    }
    $photo = $photos[$baseName] ?? null;
    $catalog = 'products/'.$product->slug.'.webp';
    // A local storage file must actually be reachable through public/storage.
    $available = fn ($file) => $file && !str_starts_with($file, 'demo/')
        && \Illuminate\Support\Facades\Storage::disk('public')->exists($file)
        && is_file(public_path('storage/'.$file));
    $url = $available($path) ? \App\Support\ImageStore::url($path)
        : ($available($catalog) ? \App\Support\ImageStore::url($catalog) : null);

    if (!$url && $photo && $path && str_starts_with($path, 'demo/') && is_file(public_path('images/home-v2/tiles/product-'.$photo.'.webp'))) {
        $url = asset('images/home-v2/tiles/product-'.$photo.'.webp');
    }
    $url ??= $product->demoPhotoUrls()[0] ?? null;
    if (!$url && $path && str_starts_with($path, 'demo/') && is_file(public_path('images/'.$path))) {
        $url = \App\Support\ImageStore::url($path);
    }
@endphp
@if($url)
    <img src="{{ $url }}" alt="" width="492" height="492" loading="lazy" decoding="async">
@else
    <div class="w-100 h-100 d-grid place-items-center bg-blush text-cherry" style="place-items:center" role="img" aria-label="{{ __($product->name) }}"><i class="bi bi-gift fs-1"></i></div>
@endif
