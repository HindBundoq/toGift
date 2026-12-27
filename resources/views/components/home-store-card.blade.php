@props(['store'])

@php
    // Cover and logo are local files named after the store; an uploaded logo wins.
    $asset = fn (string $folder) => is_file(public_path($path = "images/stores/{$folder}/{$store->slug}.webp")) ? asset($path) : null;
    $cover = $asset('covers');
    $logo = \App\Support\ImageStore::url($store->logo_path) ?? $asset('logos');
@endphp

<a class="home-store" href="{{ route('stores.show', $store) }}">
    <span class="home-store__cover">
        @if($cover)
            <img src="{{ $cover }}" alt="" width="800" height="450" loading="lazy">
        @else
            <i class="bi bi-shop" aria-hidden="true"></i>
        @endif
    </span>
    <span class="home-store__body">
        <span class="home-store__identity">
            <span class="home-store__logo">
                @if($logo)
                    <img src="{{ $logo }}" alt="" width="40" height="40" loading="lazy">
                @else
                    <i class="bi bi-shop" aria-hidden="true"></i>
                @endif
            </span>
            <h3 dir="auto">{{ $store->name }}</h3>
            @if($store->isApproved())
                <i class="bi bi-patch-check-fill home-store__verified" role="img" aria-label="{{ __('Verified') }}" title="{{ __('Verified') }}"></i>
            @endif
        </span>
        <span class="home-store__meta">{{ __($store->governorate) }} · {{ trans_choice(':count gift|:count gifts', $store->products_count) }}</span>
        <span class="home-store__action">{{ __('Visit store') }} <i class="bi bi-arrow-right" aria-hidden="true"></i></span>
    </span>
</a>
