<section class="home-v2-inner home-personal-section home-upcoming" aria-labelledby="upcoming-title">
    <div class="home-v2-heading">
        <h2 id="upcoming-title">{{ __('Upcoming occasions') }}</h2>
        <a class="home-v2-link" href="{{ route('user-occasions.index') }}">{{ __('My occasions') }} <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
    </div>
    <div class="home-upcoming__grid">
        @foreach($upcoming as $o)
            <a href="{{ route('profiles.show', $o['uo']->user) }}" class="account-upcoming__row">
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
