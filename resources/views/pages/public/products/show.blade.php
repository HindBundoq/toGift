<x-layouts.app :title="__($product->name)" :description="Str::limit($product->description, 150)">
    @php
        $user = auth()->user();
        $available = $product->isAvailable();
        $photos = $product->photoUrls();
    @endphp
    <div class="container container-wide storefront-page product-detail">
        <nav aria-label="{{ __('Breadcrumb') }}" class="mb-3">
            <ol class="breadcrumb small mb-0">
                <li class="breadcrumb-item"><a href="{{ route('products.index') }}">{{ __('Discover') }}</a></li>
                <li class="breadcrumb-item"><a href="{{ route('products.index', ['category' => $product->category->slug]) }}">{{ __($product->category->name) }}</a></li>
                <li class="breadcrumb-item active" aria-current="page">{{ __($product->name) }}</li>
            </ol>
        </nav>
        <div class="product-detail__layout">
            <div class="product-gallery" data-product-gallery>
                <div class="product-gallery__main">
                    @if($photos)
                        <img src="{{ $photos[0] }}" alt="{{ __($product->name) }}" width="900" height="900" data-gallery-main>
                    @else
                        <i class="bi bi-gift" aria-hidden="true"></i>
                    @endif
                </div>
                @if(count($photos) > 1)
                    <div class="product-gallery__thumbs" role="group" aria-label="{{ __('Product photos') }}">
                        @foreach($photos as $photo)
                            <button type="button" class="product-gallery__thumb" data-gallery-thumb="{{ $photo }}"
                                    aria-label="{{ __('View photo :number', ['number' => $loop->iteration]) }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}">
                                <img src="{{ $photo }}" alt="" width="90" height="90">
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>
            <div class="product-detail__info">
                <a class="product-detail__seller" href="{{ route('stores.show', $product->store) }}">
                    <x-store-avatar :store="$product->store" :size="36" />
                    <span dir="auto">{{ $product->store->name }}</span>
                </a>
                <h1 class="product-detail__name">{{ __($product->name) }}</h1>
                @if($rating !== null)
                    <p class="product-detail__rating"><i class="bi bi-star-fill" aria-hidden="true"></i> {{ number_format($rating, 1) }} / 5 · {{ __(':count reviews', ['count' => $reviews->count()]) }}</p>
                @else
                    <p class="product-detail__rating text-secondary">{{ __('Not rated yet') }}</p>
                @endif

                <div class="product-detail__buy">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <div class="product-detail__price"><x-money :amount="$product->price" /></div>
                        @if($available)
                            <span class="product-stock"><i class="bi bi-check-circle" aria-hidden="true"></i> {{ $product->stock <= 5 ? __('Only :count left', ['count' => $product->stock]) : __('In stock') }}</span>
                        @else
                            <span class="product-stock is-unavailable">{{ __('This gift is currently unavailable.') }}</span>
                        @endif
                    </div>
                    <p class="text-secondary small mb-0">+ <x-money :amount="config('wishly.delivery_fee')" /> {{ __('delivery across Jordan') }}</p>
                <div class="product-detail__actions">
                    @if($user?->isPersonal())
                        @if($available)
                            <a class="btn discover-apply" href="{{ route('gifts.create', $product) }}"><i class="bi bi-gift" aria-hidden="true"></i> {{ __('Send as a gift') }}</a>
                        @endif
                        @if($onWishlist)
                            <a href="{{ route('wishlist.index') }}" class="btn discover-clear"><i class="bi bi-heart-fill text-cherry" aria-hidden="true"></i> {{ __('On your wishlist') }}</a>
                        @elseif($available)
                            <form method="POST" action="{{ route('wishlist.store', $product) }}">@csrf
                                <button type="submit" class="btn discover-clear"><i class="bi bi-heart" aria-hidden="true"></i> {{ __('Add to wishlist') }}</button>
                            </form>
                        @endif
                    @elseif(!$user)
                        <a href="{{ route('register') }}" class="btn discover-apply">{{ __('Join to wish or gift') }}</a>
                    @endif
                </div>
                </div>
                <div class="product-detail__benefits">
                    <span><i class="bi bi-truck" aria-hidden="true"></i> {{ __('Delivering across Jordan') }}</span>
                    <span><i class="bi bi-shield-lock" aria-hidden="true"></i> {{ __('Recipient address stays private') }}</span>
                </div>
                <section class="product-detail__description">
                    <h3>{{ __('About this gift') }}</h3>
                    <p>{{ $product->description }}</p>
                    @php($visibleOccasions = $product->occasions->filter(fn ($occasion) => $occasion->is_active && ($occasion->is_personal || in_array($occasion->slug, config('occasions.featured'), true))))
                    @if($visibleOccasions->isNotEmpty())
                        <div class="d-flex flex-wrap gap-2">
                            @foreach($visibleOccasions as $occasion)
                                <a class="chip" href="{{ route('products.index', ['occasion' => $occasion->slug]) }}">{{ __($occasion->name) }}</a>
                            @endforeach
                        </div>
                    @endif
                </section>
            </div>
        </div>
        <section class="storefront-section" aria-labelledby="reviews-title">
            <div class="catalog-heading"><h2 id="reviews-title">{{ __('What recipients say') }}</h2><span>{{ __(':count reviews', ['count' => $reviews->count()]) }}</span></div>
            @forelse($reviews as $review)
                <article class="product-review">
                    <x-avatar :user="$review->user" :size="40" />
                    <div>
                        <strong>{{ $review->user->first_name }}</strong>
                        <span class="product-review__rating" aria-label="{{ __('Rated :rating out of 5', ['rating' => $review->rating]) }}">
                            @for($i = 1; $i <= 5; $i++)<i class="bi bi-star{{ $i <= $review->rating ? '-fill' : '' }}" aria-hidden="true"></i>@endfor
                        </span>
                        <p class="text-secondary small mb-1">{{ $review->created_at->locale(app()->getLocale())->diffForHumans() }}</p>
                        @if($review->comment)<p class="mb-0">{{ $review->comment }}</p>@endif
                    </div>
                </article>
            @empty
                <p class="text-secondary">{{ __('No reviews yet. Reviews come from people who received this gift.') }}</p>
            @endforelse
        </section>
        @if($related->isNotEmpty())
            <section class="storefront-section" aria-labelledby="related-title">
                <div class="catalog-heading"><h2 id="related-title">{{ __('You might also like') }}</h2></div>
                <div class="row g-3 g-lg-4">
                    @foreach($related as $item)
                        <div class="col-6 col-md-4 col-lg-3"><x-discover-card :product="$item" :wished="in_array($item->id, $wishedIds)" /></div>
                    @endforeach
                </div>
            </section>
        @endif
    </div>
</x-layouts.app>
