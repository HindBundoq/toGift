@php
    $product = $item->product;
    $group = $item->activeGroupGift;
    $legacyVisibility = $item->collection?->visibility;
@endphp
<article class="wishlist-tile" @if($item->isGifted()) data-granted-id="{{ $item->id }}" @endif>
    <div class="wishlist-tile__visual">
        <a class="wishlist-tile__image" href="{{ route('products.show', $product) }}" tabindex="-1" aria-hidden="true">
            <x-product-image :product="$product" alt="" />
        </a>
        @if($item->isGifted())
            <span class="wishlist-tile__status wishlist-tile__status--granted"><i class="bi bi-check-circle-fill" aria-hidden="true"></i> {{ __('Wish granted') }}</span>
        @elseif($group)
            <span class="wishlist-tile__status wishlist-tile__status--group"><i class="bi bi-people-fill" aria-hidden="true"></i> {{ __('Gift Together') }}</span>
        @elseif(! $product->isAvailable())
            <span class="wishlist-tile__status">{{ __('Unavailable for now') }}</span>
        @endif
        @unless($item->isGifted() || $group)
            <div class="dropdown wishlist-tile__menu">
                <button type="button" class="wishlist-tile__more" data-bs-toggle="dropdown" aria-expanded="false" aria-label="{{ __('Options for :product', ['product' => __($product->name)]) }}">
                    <i class="bi bi-three-dots" aria-hidden="true"></i>
                </button>
                <div class="dropdown-menu dropdown-menu-end">
                    <form method="POST" action="{{ route('wishlist.destroy', $item) }}" data-confirm="{{ __('Remove :product from your wishlist?', ['product' => __($product->name)]) }}">
                        @csrf @method('DELETE')
                        <button type="submit" class="dropdown-item text-danger"><i class="bi bi-trash3" aria-hidden="true"></i> {{ __('Remove') }}</button>
                    </form>
                </div>
            </div>
        @endunless
    </div>
    <div class="wishlist-tile__body">
        <span class="wishlist-tile__store" dir="auto">{{ $product->store->name }}</span>
        <a class="wishlist-tile__title" href="{{ route('products.show', $product) }}">{{ __($product->name) }}</a>
        <strong class="wishlist-tile__price"><x-money :amount="$product->price" /></strong>
        @if($legacyVisibility === 'private' || ($legacyVisibility === 'followers' && auth()->user()->wishlist_visibility === 'public'))
            <span class="wishlist-tile__private"><i class="bi bi-lock" aria-hidden="true"></i> {{ $legacyVisibility === 'private' ? __('Only me') : __('Followers only') }}</span>
        @endif
        @if($group && ! $item->isGifted())
            @php($percent = max(0, min(100, $group->progressPercent())))
            <div class="wishlist-tile__group">
                <div><strong>{{ __(':percent% collected', ['percent' => $percent]) }}</strong></div>
                <progress value="{{ $percent }}" max="100" aria-label="{{ __('Group gift progress') }}"></progress>
                <a href="{{ route('group-gifts.show', $group) }}">{{ __('See progress') }} <i class="bi bi-arrow-up-right" aria-hidden="true"></i></a>
            </div>
        @endif
    </div>
</article>
