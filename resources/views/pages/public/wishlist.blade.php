<x-layouts.app :title="__(':name\'s wishlist', ['name' => $profile->first_name])">
    <div class="container container-wide wishlist-studio wishlist-public">
        <header class="wishlist-studio__header">
            <div class="d-flex align-items-center gap-3">
                <a href="{{ route('profiles.show', $profile) }}" aria-label="{{ $profile->full_name }}"><x-avatar :user="$profile" :size="64" class="rounded-circle" /></a>
                <h1>{{ __(":name's wishlist", ['name' => $profile->first_name]) }}</h1>
            </div>
            @if($isOwner)
                <a href="{{ route('wishlist.index') }}" class="btn wishlist-studio__primary">{{ __('My wishlist') }}</a>
            @elseif($canView && $items->isNotEmpty() && ! auth()->check())
                <a href="{{ route('login') }}" class="btn wishlist-studio__primary">{{ __('Log in to send a gift') }}</a>
            @endif
        </header>
        @if(! $canView)
            <x-empty icon="lock" :title="__('Only followers can see this wishlist')" :text="__('Follow :name to see what they\'re wishing for.', ['name' => $profile->first_name])">
                <a href="{{ route('profiles.show', $profile) }}" class="btn btn-primary">{{ __('View profile') }}</a>
            </x-empty>
        @elseif($items->isEmpty())
            <x-empty icon="heart" :title="__('No wishes yet')" />
        @else
            <div class="wishlist-studio__grid">
                @foreach($items as $item)
                    @include('pages.user._wish-card', ['item' => $item, 'owner' => $isOwner])
                @endforeach
            </div>
        @endif
    </div>
</x-layouts.app>
