<section class="personal-bento__panel home-upcoming" aria-labelledby="upcoming-title">
    <div class="home-v2-heading">
        <h2 id="upcoming-title">{{ __('Friends’ upcoming occasions') }}</h2>
    </div>
    <div class="home-upcoming__grid">
        @foreach($upcoming->take(3) as $o)
            <a href="{{ route('profiles.wishlist', ['user' => $o['uo']->user->username]) }}" class="account-upcoming__row">
                <span class="account-date">
                    <small>{{ $o['next']->locale(app()->getLocale())->translatedFormat('M') }}</small>
                    <strong>{{ $o['next']->format('j') }}</strong>
                </span>
                <span class="flex-grow-1">
                    <span class="d-block fw-semibold">{{ __($o['uo']->occasion->name) }}</span>
                    <span class="small text-secondary"><bdi>{{ $o['uo']->user->full_name }}</bdi> · {{ $o['next']->isToday() ? __('Today!') : __('In :days days', ['days' => (int) now()->startOfDay()->diffInDays($o['next'])]) }}</span>
                </span>
                <x-home-avatar :user="$o['uo']->user" :size="42" />
            </a>
        @endforeach
    </div>
</section>
