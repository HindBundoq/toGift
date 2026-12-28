<x-layouts.app :title="__('My wishlist')">
    @php
        $user = auth()->user();
        $saved = $items->reject(fn ($item) => $item->isGifted());
        $granted = $items->filter(fn ($item) => $item->isGifted());
        $groups = $saved->filter(fn ($item) => $item->activeGroupGift !== null);
        $full = $activeCount >= $limit;
        $requested = request()->query('tab', 'wishes');
        $tab = in_array($requested, ['wishes', 'group', 'granted'], true) ? $requested : 'wishes';
        $shown = match ($tab) { 'group' => $groups, 'granted' => $granted, default => $saved };
    @endphp
    <div class="container container-wide wishlist-studio" data-wishlist-studio
         data-wishlist-owner="{{ $user->id }}" data-wishlist-tab="{{ $tab }}"
         data-granted-ids="{{ $granted->pluck('id')->implode(',') }}">
        <header class="wishlist-studio__header">
            <h1><i class="bi bi-heart-fill" aria-hidden="true"></i> {{ __('My wishlist') }}</h1>
            @unless($full || ($tab === 'wishes' && $saved->isEmpty()))
                <a href="{{ route('products.index') }}" class="btn wishlist-studio__primary"><i class="bi bi-plus-lg" aria-hidden="true"></i> {{ __('Add gifts') }}</a>
            @endunless
        </header>
        <div class="wishlist-toolbar">
            <div class="wishlist-link">
                <label class="visually-hidden" for="wishlist-share-url">{{ __('Wishlist link') }}</label>
                <i class="bi bi-link-45deg wishlist-link__icon" aria-hidden="true"></i>
                <input id="wishlist-share-url" readonly dir="ltr" value="{{ route('profiles.wishlist', ['user' => $user->username]) }}" aria-label="{{ __('Wishlist link') }}">
                <button type="button" class="wishlist-link__copy" data-wishlist-copy data-copied="{{ __('Link copied') }}" data-failed="{{ __('Copy the selected link manually.') }}">
                    <i class="bi bi-copy" aria-hidden="true"></i> <span data-copy-label>{{ __('Copy link') }}</span>
                </button>
                <span class="visually-hidden" role="status" data-wishlist-copy-status></span>
            </div>
            <form method="POST" action="{{ route('wishlist.visibility') }}" class="wishlist-visibility">
                @csrf @method('PATCH')
                <label for="wishlist_visibility" class="visually-hidden">{{ __('Who can see it') }}</label>
                <i class="bi {{ $user->wishlist_visibility === 'public' ? 'bi-globe2' : 'bi-people' }}" aria-hidden="true"></i>
                <select id="wishlist_visibility" name="wishlist_visibility" onchange="this.form.submit()">
                    <option value="public" @selected($user->wishlist_visibility === 'public')>{{ __('Anyone with the link') }}</option>
                    <option value="followers" @selected($user->wishlist_visibility === 'followers')>{{ __('Followers only') }}</option>
                </select>
                <noscript><button class="btn wishlist-studio__primary">{{ __('Save') }}</button></noscript>
            </form>
        </div>
        @if($full)
            <div class="wishlist-notice" role="status"><i class="bi bi-heart-fill" aria-hidden="true"></i> {{ __('Your wishlist is full (:limit gifts). Remove one first.', ['limit' => $limit]) }}</div>
        @endif
        <nav class="wishlist-tabs" aria-label="{{ __('Wishlist') }}">
            @foreach(['wishes' => ['Wishes', 'heart', $activeCount], 'group' => ['Gift Together', 'people', $groups->count()], 'granted' => ['Granted wishes', 'gift', $granted->count()]] as $key => [$label, $icon, $count])
                <a href="{{ route('wishlist.index', $key === 'wishes' ? [] : ['tab' => $key]) }}"
                   class="wishlist-tabs__tab {{ $tab === $key ? 'is-active' : '' }}"
                   @if($tab === $key) aria-current="page" @endif
                   @if($key === 'granted') data-granted-tab @endif>
                    <i class="bi bi-{{ $icon }}" aria-hidden="true"></i>
                    <span>{{ __($label) }}</span>
                    <span class="wishlist-tabs__count" @if($key === 'wishes') title="{{ __(':count of :limit wishes', ['count' => $activeCount, 'limit' => $limit]) }}" @endif>{{ $count }}@if($key === 'wishes')/{{ $limit }}@endif</span>
                </a>
            @endforeach
        </nav>
        @if($shown->isEmpty())
            @if($tab === 'wishes')
                <div class="wishlist-empty">
                    <div class="wishlist-empty__icon" aria-hidden="true"><i class="bi bi-gift"></i><i class="bi bi-stars"></i></div>
                    <h2>{{ __('Your wishlist is empty') }}</h2>
                    <a href="{{ route('products.index') }}" class="btn wishlist-studio__primary"><i class="bi bi-plus-lg" aria-hidden="true"></i> {{ __('Discover gifts') }}</a>
                </div>
            @else
                <div class="wishlist-empty wishlist-empty--quiet">
                    <div class="wishlist-empty__icon" aria-hidden="true"><i class="bi {{ $tab === 'group' ? 'bi-people' : 'bi-gift' }}"></i></div>
                    <h2>{{ $tab === 'group' ? __('No group gifts yet') : __('No granted wishes yet') }}</h2>
                </div>
            @endif
        @else
            <div class="wishlist-studio__grid">
                @foreach($shown as $item)
                    @include('pages.user._wishlist-studio-card', ['item' => $item])
                @endforeach
            </div>
        @endif
    </div>
</x-layouts.app>
