@props(['store'])
@php
    $approved = in_array($store->slug, ['petal-bloom', 'wrapped-with-love', 'olive-roots', 'luna-jewelry'], true);
    $cover = 'images/stores/covers/'.$store->slug.'.webp';
@endphp
<span class="home-v2-store-media">
    @if($approved)
        <span class="home-v2-sprite home-v2-sprite--store home-v2-photo--{{ $store->slug }}" aria-hidden="true"></span>
    @elseif(is_file(public_path($cover)))
        <img src="{{ asset($cover) }}" alt="" width="800" height="450" loading="lazy">
    @elseif($store->logo_path)
        <img class="home-v2-store-media__logo" src="{{ \App\Support\ImageStore::url($store->logo_path) }}" alt="" loading="lazy">
    @else
        <i class="bi bi-shop" aria-hidden="true"></i>
    @endif
</span>
