<x-layouts.app :title="$profile->full_name">
    @php($viewer = auth()->user())
    <div class="container pt-4" style="max-width:1100px">
        <section class="surface rounded-4 overflow-hidden border">
        <div class="p-3 p-md-4 d-flex flex-wrap align-items-center gap-3">
            <div class="position-relative flex-shrink-0">
                <x-avatar :user="$profile" :size="76" :initials="true" />
                @if($isOwner)
                <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="position-absolute" style="bottom:0;inset-inline-end:0;z-index:2">
                    @csrf @method('PATCH')
                    <input type="hidden" name="settings_section" value="avatar">
                    <input type="hidden" name="return_to_profile" value="1">
                    <input type="file" name="avatar" id="profile-avatar-upload" class="visually-hidden" accept="image/jpeg,image/png,image/webp" onchange="if(this.files.length) this.form.requestSubmit()">
                    <button type="button" class="btn btn-light rounded-circle shadow-sm" aria-label="{{ __('Photo') }}" title="{{ __('Photo') }}" onclick="document.getElementById('profile-avatar-upload').click()"><i class="bi bi-pencil" aria-hidden="true"></i></button>
                </form>
            @endif
            </div>
            @if($isOwner && $errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif
            <div class="flex-grow-1" style="min-width:180px">
                <h1 class="h3 mb-0">{{ $profile->full_name }}</h1>
                <p class="text-secondary mb-2">{{ '@'.$profile->username }}</p>
                @if($profile->bio)<p class="mb-2" style="max-width:60ch">{{ $profile->bio }}</p>@endif
                <p class="mb-0 small">
                    <a href="{{ route('profiles.followers', $profile->username) }}" class="text-body text-decoration-none"><strong>{{ $profile->followers_count }}</strong> {{ __('Followers') }}</a> ·
                    <a href="{{ route('profiles.following', $profile->username) }}" class="text-body text-decoration-none"><strong>{{ $profile->following_count }}</strong> {{ __('Following') }}</a>
                </p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <button type="button" class="btn btn-glass" id="share-profile" data-url="{{ route('profiles.show', $profile->username) }}"><i class="bi bi-share" aria-hidden="true"></i> {{ __('Share profile') }}</button>
                <span id="share-profile-status" role="status" class="small align-self-center"></span>
                @if($isOwner)
                    <a href="{{ route('orders.index') }}" class="btn btn-light">{{ __('My gifts') }}</a>
                    <a href="{{ route('profile.edit') }}" class="btn btn-primary"><i class="bi bi-pencil" aria-hidden="true"></i>{{ __('Edit profile') }}</a>
                @elseif($viewer?->isPersonal())
                    <a class="btn btn-glass" href="{{ route('messages.show', $profile) }}"><i class="bi bi-chat-dots"></i> {{ __('Send message') }}</a>
                    @if($isFollowing)
                        <form method="POST" action="{{ route('follows.destroy', $profile) }}">@csrf @method('DELETE')<button class="btn btn-glass">{{ __('Following') }} <i class="bi bi-check2" aria-hidden="true"></i></button></form>
                    @else
                        <form method="POST" action="{{ route('follows.store', $profile) }}">@csrf<button class="btn btn-primary"><i class="bi bi-person-plus" aria-hidden="true"></i>{{ __('Follow') }}</button></form>
                    @endif
                @elseif(! $viewer)
                    <a href="{{ route('login') }}" class="btn btn-primary">{{ __('Log in to follow') }}</a>
                @endif
            </div>
        </div>
        </section>
    </div>

    <div class="container py-4" style="max-width:1100px">
        <div class="row g-4">
            <div class="col-lg-8 order-2 order-lg-1" id="profile-wishes">
                <h2 class="h5 mb-3">{{ $isOwner ? __('Your wishlist') : __(":name's wishlist", ['name' => $profile->first_name]) }}</h2>
                @if(! $canView)
                    <x-empty icon="lock" :title="__('Only followers can see this wishlist')" :text="__('Follow :name to see what they\'re wishing for.', ['name' => $profile->first_name])" />
                @elseif($items->isEmpty())
                    <x-empty icon="heart" :title="__('No wishes yet')" :text="$isOwner ? __('Browse gifts and tap the heart to add them here.') : __(':name has not added any wishes yet.', ['name' => $profile->first_name])">
                        @if($isOwner)<a href="{{ route('products.index') }}" class="btn btn-primary">{{ __('Discover gifts') }}</a>@endif
                    </x-empty>
                @else
                    <div class="row g-3">
                        @foreach($items as $item)
                            <div class="col-6 col-md-4">@include('pages.user._wish-card', ['item' => $item, 'owner' => $isOwner, 'compactProfile' => true])</div>
                        @endforeach
                    </div>
                @endif
            </div>
            <aside class="col-lg-4 order-1 order-lg-2" id="profile-occasions">
                <div class="surface p-3 p-lg-4">
                    <h2 class="h5 mb-3"><i class="bi bi-calendar-heart text-cherry" aria-hidden="true"></i> {{ __('Upcoming occasions') }}</h2>
                    @forelse($occasions as $o)
                        <div class="d-flex align-items-center gap-3 py-2 @if(!$loop->last) border-bottom @endif">
                            <div class="text-center rounded-3 bg-blush px-2 py-1" style="min-width:56px">
                                <div class="small fw-bold text-cherry">{{ $o['next']->locale(app()->getLocale())->translatedFormat('M') }}</div>
                                <div class="fs-5 fw-bold lh-1">{{ $o['next']->format('j') }}</div>
                            </div>
                            <div>
                                <div class="fw-semibold">{{ __($o['uo']->occasion->name) }}</div>
                                <div class="small text-secondary">{{ $o['next']->isToday() ? __('Today!') : __('In :days days', ['days' => (int) now()->startOfDay()->diffInDays($o['next'])]) }}</div>
                            </div>
                        </div>
                    @empty
                        <p class="text-secondary mb-0">{{ __('No occasions saved yet.') }}</p>
                    @endforelse
                    @if($isOwner)<a href="{{ route('user-occasions.index') }}" class="btn btn-light w-100 mt-3">{{ __('Manage my occasions') }}</a>@endif
                </div>
            </aside>
        </div>
    </div>
    <style>
        .profile-wish-card .gift-card__media { aspect-ratio: 4 / 3; }
        .profile-wish-card .gift-card__body { padding: .75rem; }
        .profile-wish-card .gift-card__title { font-size: .95rem; }
        .profile-wish-card .wish-state { inset: auto .4rem .4rem; padding: .3rem; background: white; backdrop-filter: none; border-radius: .4rem; font-size: .75rem; text-align: center; }
        .profile-wish-card .gift-card__price { white-space: nowrap; }
        .profile-wish-card .btn { font-size: .75rem; }
    </style>
    <script>
        document.getElementById('share-profile').addEventListener('click', async function () {
            const url = this.dataset.url;
            try {
                if (navigator.share) { await navigator.share({url}); return; }
                await navigator.clipboard.writeText(url);
                document.getElementById('share-profile-status').textContent = @json(__('Link copied'));
            } catch (error) {
                if (error.name !== 'AbortError') window.prompt(@json(__('Share profile')), url);
            }
        });
    </script>
</x-layouts.app>
