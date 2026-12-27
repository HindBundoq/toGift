@php
    $coverPaths = [
        'images/stores/covers/'.$store->slug.'.webp',
        'images/home-v2/tiles/store-'.$store->slug.'.webp',
    ];
    $cover = collect($coverPaths)->first(fn ($path) => is_file(public_path($path)));
    $logoFile = 'images/stores/logos/'.$store->slug.'.webp';
    $logo = \App\Support\ImageStore::url($store->logo_path)
        ?? (is_file(public_path($logoFile)) ? asset($logoFile) : null);
    $rating = $store->store_rating ?? null;
    $reviewCount = (int) ($store->store_review_count ?? 0);
@endphp
<a class="store-gallery-card" href="{{ route('stores.show', $store) }}">
    <span class="store-gallery-card__visual">
        <span class="store-gallery-card__cover">
            @if($cover)
                <img src="{{ asset($cover) }}" alt="" width="800" height="500" loading="lazy" decoding="async">
            @else
                <span class="store-gallery-card__placeholder" aria-hidden="true">
                    <i class="bi bi-shop-window"></i>
                </span>
            @endif
        </span>
        <span class="store-gallery-card__logo">
            @if($logo)
                <img src="{{ $logo }}" alt="" width="64" height="64" loading="lazy">
            @else
                <span aria-hidden="true">{{ mb_substr($store->name, 0, 1) }}</span>
            @endif
        </span>
        <span class="store-gallery-card__arrow" aria-hidden="true">
            <i class="bi bi-arrow-up-{{ app()->getLocale() === 'ar' ? 'left' : 'right' }}"></i>
        </span>
    </span>
    <div class="store-gallery-card__body">
        <div class="store-gallery-card__identity">
            <h3 dir="auto">{{ $store->name }}</h3>
            @if($store->isApproved())
                <span class="store-gallery-card__badges">
                    <i class="bi bi-patch-check-fill store-gallery-card__verified" role="img" aria-label="{{ __('Verified') }}" title="{{ __('Verified') }}"></i>
                    <x-store-sustainability-badge :store="$store" :interactive="false" />
                </span>
            @endif
        </div>
        @if($rating !== null && $reviewCount > 0)
            <span class="store-gallery-card__rating" aria-label="{{ __('Rated :rating out of 5', ['rating' => number_format($rating, 1)]) }} · {{ __(':count reviews', ['count' => $reviewCount]) }}">
                <span class="store-gallery-card__stars" aria-hidden="true">
                    @for($star = 1; $star <= 5; $star++)
                        <i class="bi {{ $rating >= $star - .25 ? 'bi-star-fill' : ($rating >= $star - .75 ? 'bi-star-half' : 'bi-star') }}"></i>
                    @endfor
                </span>
                <strong aria-hidden="true">{{ number_format($rating, 1) }}</strong>
                <span aria-hidden="true">({{ $reviewCount }})</span>
            </span>
        @endif
        @if($store->description)
            <p dir="auto">{{ $store->description }}</p>
        @endif
    </div>
</a>
