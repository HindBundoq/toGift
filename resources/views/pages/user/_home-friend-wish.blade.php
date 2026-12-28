@php($product = $item->product)
<article class="personal-friend-wish">
    <a class="personal-friend-wish__image" href="{{ route('products.show', $product) }}" tabindex="-1" aria-hidden="true"><x-home-v2-product-media :product="$product" /></a>
    <div class="personal-friend-wish__body">
        <a class="personal-friend-wish__person" href="{{ route('profiles.wishlist', ['user' => $item->user->username]) }}">
            <x-home-avatar :user="$item->user" :size="34" /> <bdi>{{ $item->user->full_name }}</bdi>
        </a>
        <a class="personal-friend-wish__title" href="{{ route('products.show', $product) }}">{{ __($product->name) }}</a>
        <span class="home-personal-muted" dir="auto">{{ $product->store->name }}</span>
        <strong class="personal-friend-wish__price"><x-money :amount="$product->price" /></strong>
        @if($item->reservedForOther(auth()->id()))
            <span class="home-personal-muted">{{ __('Reserved by a friend') }}</span>
        @else
            <div class="personal-friend-wish__actions">
                <a class="btn btn-primary" href="{{ route('gifts.create', [$product, 'item' => $item->id]) }}"><i class="bi bi-gift" aria-hidden="true"></i> {{ __('Gift it') }}</a>
                @unless($item->hasReservation())
                    <div class="dropdown">
                        <button type="button" class="personal-friend-wish__more" data-bs-toggle="dropdown" aria-expanded="false" aria-label="{{ __('Options for :product', ['product' => __($product->name)]) }}"><i class="bi bi-three-dots" aria-hidden="true"></i></button>
                        <div class="dropdown-menu dropdown-menu-end">
                            <form method="POST" action="{{ route('group-gifts.store', $item) }}" data-confirm="{{ __('Start a Gift Together for :product? Friends will have :days days to chip in.', ['product' => __($product->name), 'days' => config('wishly.group_gift.deadline_days')]) }}">
                                @csrf
                                <button class="dropdown-item" type="submit"><i class="bi bi-people" aria-hidden="true"></i> {{ __('Gift together') }}</button>
                            </form>
                        </div>
                    </div>
                @endunless
            </div>
        @endif
    </div>
</article>
