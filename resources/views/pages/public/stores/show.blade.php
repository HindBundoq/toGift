<x-layouts.app :title="$store->name">
    @php
        $logo = \App\Support\ImageStore::url($store->logo_path);
        $cover = 'images/stores/covers/'.$store->slug.'.webp';
        $existingPhoto = 'images/home-v2/tiles/store-'.$store->slug.'.webp';
        $coverUrl = is_file(public_path($cover)) ? asset($cover)
            : (is_file(public_path($existingPhoto)) ? asset($existingPhoto) : null);
        $viewer = auth()->user();
        $canMessage = $viewer?->isPersonal() && $viewer->is_active
            && $store->owner?->is_active && $store->owner->isVendor();
    @endphp

    <div class="container container-wide discover-page store-profile">
        <a href="{{ route('stores.index') }}" class="store-profile__back">
            <i class="bi bi-arrow-{{ app()->getLocale() === 'ar' ? 'right' : 'left' }}" aria-hidden="true"></i>
            {{ __('All stores') }}
        </a>

        <section class="store-profile__header" aria-labelledby="store-name">
            <div class="store-profile__cover">
                @if($coverUrl)
                    <img src="{{ $coverUrl }}" alt="" decoding="async">
                @else
                    <i class="bi bi-shop" aria-hidden="true"></i>
                @endif
            </div>
            <div class="store-profile__identity">
                <div class="store-profile__logo">
                    @if($logo)
                        <img src="{{ $logo }}" alt="">
                    @else
                        <span aria-hidden="true">{{ mb_substr($store->name, 0, 1) }}</span>
                    @endif
                </div>
                <div class="store-profile__details">
                    <div class="store-profile__name-row">
                        <h1 id="store-name" dir="auto">{{ $store->name }}</h1>
                        <span class="store-profile__badges">
                            <i class="bi bi-patch-check-fill store-profile__verified" title="{{ __('Verified by toGift') }}" aria-label="{{ __('Verified by toGift') }}" role="img"></i>
                            @if($store->approvedSustainabilityClaims->isNotEmpty())
                                @php($badgeLabels = $store->approvedSustainabilityClaims->map(fn ($claim) => __(\App\Models\StoreSustainabilityClaim::BADGES[$claim->badge]['label']))->implode(' · '))
                                <button type="button" class="store-profile__eco-mark" data-store-sustainability
                                        title="{{ __('Sustainability badges') }}: {{ $badgeLabels }}"
                                        aria-label="{{ __('Sustainability badges') }}: {{ $badgeLabels }}">
                                    <i class="bi bi-tree-fill" aria-hidden="true"></i>
                                </button>
                            @endif
                        </span>
                    </div>
                    <div class="store-profile__stats">
                        @if($store->profile_review_count > 0)
                            <div class="store-profile__rating" aria-label="{{ __('Rated :rating out of 5', ['rating' => number_format($store->profile_rating, 1)]) }}">
                                <i class="bi bi-star-fill" aria-hidden="true"></i>
                                <strong>{{ number_format($store->profile_rating, 1) }}</strong>
                                <span>({{ $store->profile_review_count }})</span>
                            </div>
                        @endif
                        <span class="store-profile__followers">
                            <strong>{{ number_format($store->followers_count) }}</strong> {{ $store->followers_count == 1 ? __('Follower') : __('Followers') }}
                        </span>
                    </div>
                </div>
                <div class="store-profile__actions">
                    @if($viewer?->isPersonal() && $viewer->is_active)
                        <form class="store-profile__follow-form" method="POST" action="{{ route($isFollowing ? 'stores.unfollow' : 'stores.follow', $store) }}">
                            @csrf
                            @if($isFollowing)
                                @method('DELETE')
                            @endif
                            <button type="submit" class="btn store-profile__follow {{ $isFollowing ? 'is-following' : '' }}" aria-label="{{ $isFollowing ? __('Unfollow this store') : __('Follow this store') }}" title="{{ $isFollowing ? __('Unfollow') : __('Follow') }}">
                                <i class="bi {{ $isFollowing ? 'bi-check2' : 'bi-plus-lg' }}" aria-hidden="true"></i>
                                {{ $isFollowing ? __('Following') : __('Follow') }}
                            </button>
                        </form>
                    @elseif(!$viewer)
                        <a class="btn store-profile__follow" href="{{ route('login') }}" aria-label="{{ __('Log in to follow') }}">
                            <i class="bi bi-plus-lg" aria-hidden="true"></i> {{ __('Follow') }}
                        </a>
                    @endif
                    @if($canMessage)
                        <a class="btn store-profile__message" href="{{ route('store-messages.show', $store) }}">
                            <i class="bi bi-chat-dots" aria-hidden="true"></i> {{ __('Message store') }}
                        </a>
                    @endif
                </div>
            </div>
            @if($store->description)
                <p class="store-profile__description" dir="auto">{{ $store->description }}</p>
            @endif
        </section>

        @if(!$store->canSell())
            <x-empty icon="pause-circle" :title="__('This store is taking a short break')" :text="__('Its gifts will be back soon.')" />
        @else
            <section class="store-profile__catalog" aria-labelledby="store-products">
                <div class="store-profile__catalog-heading">
                    <h2 id="store-products">{{ __('Products') }}</h2>
                    <span>{{ __(':count gifts found', ['count' => $products->total()]) }}</span>
                </div>
                <form class="store-profile__filters" method="GET" action="{{ route('stores.show', $store) }}">
                    <div class="store-profile__search">
                        <label for="store-gifts-query" class="visually-hidden">{{ __('Search gifts') }}</label>
                        <i class="bi bi-search" aria-hidden="true"></i>
                        <input type="search" name="q" id="store-gifts-query" maxlength="80" dir="auto" class="form-control" value="{{ $filters['q'] ?? '' }}" placeholder="{{ __('Search gifts') }}">
                    </div>
                    <div class="store-profile__sort">
                        <label for="store-gifts-sort" class="visually-hidden">{{ __('Sort by') }}</label>
                        <select name="sort" class="form-select" id="store-gifts-sort">
                            <option value="newest" @selected(($filters['sort'] ?? 'newest') === 'newest')>{{ __('Newest') }}</option>
                            <option value="price_asc" @selected(($filters['sort'] ?? '') === 'price_asc')>{{ __('Price: low to high') }}</option>
                            <option value="price_desc" @selected(($filters['sort'] ?? '') === 'price_desc')>{{ __('Price: high to low') }}</option>
                        </select>
                    </div>
                    <button class="btn discover-apply" type="submit">{{ __('Apply filters') }}</button>
                    @if(!empty($filters['q']) || ($filters['sort'] ?? 'newest') !== 'newest')
                        <a class="btn discover-clear" href="{{ route('stores.show', $store) }}">{{ __('Clear all') }}</a>
                    @endif
                </form>
                @if($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif
                @if($products->isEmpty())
                    <x-empty :title="__('No gifts match those filters')" :text="__('Try another search.')" />
                @else
                    <div class="row g-3 g-lg-4 store-profile__grid">
                        @foreach($products as $product)
                            <div class="col-6 col-md-4 col-lg-3"><x-discover-card :product="$product" :wished="in_array($product->id, $wishedIds)" /></div>
                        @endforeach
                    </div>
                    <x-catalog-pagination :items="$products" :arrows="true" />
                @endif
            </section>
        @endif
    </div>
</x-layouts.app>
