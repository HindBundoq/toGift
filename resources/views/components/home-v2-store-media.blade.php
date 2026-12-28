@props(['store'])
@php
    $approved = in_array($store->slug, ['petal-bloom', 'wrapped-with-love', 'olive-roots', 'luna-jewelry'], true);
    $photoWidth = $store->slug === 'olive-roots' ? 800 : 496;
    $photoHeight = $store->slug === 'olive-roots' ? 450 : 496;
    $cover = 'images/stores/covers/'.$store->slug.'.webp';
@endphp
<span class="home-v2-store-media">
    @if($store->cover_path)
        <img src="{{ \App\Support\StoreMedia::cover($store) }}" alt="" width="800" height="450" loading="lazy" decoding="async">
    @elseif($approved)
        <img src="{{ asset('images/home-v2/tiles/store-'.$store->slug.'.webp') }}" alt="" width="{{ $photoWidth }}" height="{{ $photoHeight }}" loading="lazy" decoding="async">
    @elseif(is_file(public_path($cover)))
        <img src="{{ asset($cover) }}" alt="" width="800" height="450" loading="lazy" decoding="async">
    @elseif($store->logo_path)
        <img class="home-v2-store-media__logo" src="{{ \App\Support\ImageStore::url($store->logo_path) }}" alt="" loading="lazy">
    @else
        <i class="bi bi-shop" aria-hidden="true"></i>
    @endif
</span>
