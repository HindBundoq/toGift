@props(['product'])
@php
    $photos = [
        'Minimalist Chain Bracelet' => 'bracelet',
        'Woven Wall Hanging' => 'woven',
        'Storytime Puppet Pair' => 'puppet',
        'Reading Notes Journal' => 'journal',
    ];
    $photo = $photos[$product->name] ?? null;
    $catalog = \Illuminate\Support\Facades\Storage::disk('public')->exists('products/'.$product->slug.'.webp');
    $custom = $product->image_path && !str_starts_with($product->image_path, 'demo/');
@endphp
@if($photo && !$catalog && !$custom)
    <span class="home-v2-sprite home-v2-sprite--product home-v2-photo--{{ $photo }}" aria-hidden="true"></span>
@else
    <x-product-image :product="$product" alt="" />
@endif
