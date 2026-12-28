<section class="personal-bento__panel personal-bento__panel--group" aria-labelledby="gt-title">
    <div class="home-v2-heading"><h2 id="gt-title">{{ __('Gift Together') }}</h2></div>
    <div class="personal-group-list">
        @foreach($groupGifts as $entry)
            @php($g = $entry['gift'])
            <a href="{{ route('group-gifts.show', $g) }}" class="personal-group">
                <div class="personal-group__top">
                    <span class="personal-group__image"><x-home-v2-product-media :product="$g->wishlistItem->product" /></span>
                    <span class="personal-group__identity">
                        @if($entry['percent'] >= 80 && $entry['remaining'] > 0)
                            <small class="personal-group__near">{{ __('Almost there!') }}</small>
                        @endif
                        <strong>{{ __($g->wishlistItem->product->name) }}</strong>
                        <span>{{ __('For :name', ['name' => $g->wishlistItem->user->full_name]) }}</span>
                    </span>
                </div>
                <div class="personal-group__amount">
                    <strong><x-money :amount="\App\Support\Money::fromFils($entry['paid'])" /></strong>
                    <span>/ <x-money :amount="\App\Support\Money::fromFils($entry['target'])" /></span>
                </div>
                <progress value="{{ $entry['percent'] }}" max="100" aria-label="{{ __('Group gift progress') }}"></progress>
                @if($entry['percent'] >= 80 && $entry['remaining'] > 0)
                    <small class="personal-group__near">{{ __(':amount left to fund', ['amount' => \App\Support\Money::format(\App\Support\Money::fromFils($entry['remaining']))]) }}</small>
                @endif
                <div class="personal-group__bottom">
                    <span class="home-personal-muted">{{ __('Ends :time', ['time' => $g->deadline_at->locale(app()->getLocale())->diffForHumans()]) }}</span>
                    <span class="personal-group__cta">{{ $entry['canContribute'] ? __('Join Gift Together') : __('See progress') }} <i class="bi bi-arrow-right" aria-hidden="true"></i></span>
                </div>
            </a>
        @endforeach
    </div>
</section>
