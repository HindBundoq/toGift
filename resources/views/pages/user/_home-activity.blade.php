@if($groupGifts->isNotEmpty())
    <section class="home-v2-inner home-personal-section" aria-labelledby="gt-title">
        <div class="home-v2-heading">
            <h2 id="gt-title">{{ __('Gift together') }}</h2>
        </div>
        <div class="home-group-grid">
            @foreach($groupGifts as $g)
                <a href="{{ route('group-gifts.show', $g) }}" class="home-group-card">
                    <span class="home-group-card__photo"><x-home-v2-product-media :product="$g->wishlistItem->product" /></span>
                    <span class="home-group-card__body">
                        <strong>{{ __($g->wishlistItem->product->name) }}</strong>
                        <span class="home-personal-muted">{{ __('For :name', ['name' => $g->wishlistItem->user->full_name]) }} · {{ __('Ends :time', ['time' => $g->deadline_at->locale(app()->getLocale())->diffForHumans()]) }}</span>
                        <span class="progress-gift" role="progressbar" aria-label="{{ __('Group gift progress') }}" aria-valuenow="{{ $g->progressPercent() }}" aria-valuemin="0" aria-valuemax="100"><span style="width:{{ $g->progressPercent() }}%"></span></span>
                        <span class="home-personal-muted">{{ __(':percent% collected', ['percent' => $g->progressPercent()]) }}</span>
                    </span>
                    <i class="bi bi-arrow-right" aria-hidden="true"></i>
                </a>
            @endforeach
        </div>
    </section>
@endif

<section class="home-v2-inner home-personal-section" aria-labelledby="wishes-title">
    <div class="home-v2-heading">
        <h2 id="wishes-title">{{ __("Friends' new wishes") }}</h2>
    </div>
    @if($wishes->isEmpty())
        <div class="home-personal-notice">
            <i class="bi bi-heart" aria-hidden="true"></i>
            <div>
                <p>{{ $friendCount ? __('No new wishes yet') : __('Follow friends to see their wishes') }}</p>
            </div>
            @if(!$friendCount)
                <a href="{{ route('people.index') }}" class="btn btn-outline-primary">{{ __('Find people') }}</a>
            @endif
        </div>
    @else
        <div class="home-wishes-grid">
            @foreach($wishes as $item)
                @include('pages.user._wish-card', ['item' => $item, 'owner' => false, 'homePreview' => true])
            @endforeach
        </div>
    @endif
</section>
