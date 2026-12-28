@php
    $today = \Illuminate\Support\Carbon::parse(now(config('occasions.timezone'))->toDateString());
    $season = $occasions->map(fn ($occasion) => ['occasion' => $occasion, 'date' => $occasion->nextDate($today)])
        ->filter(fn ($entry) => $entry['date'] && $entry['date']->lte($today->copy()->addDays(45)))
        ->sortBy('date')->first();
    $newStore = $stores->first(fn ($store) => $store->approved_at && $store->approved_at->gte(now()->subDays(30)));
    $slides = collect();
    if ($season) {
        $slides->push(['title' => __($season['occasion']->name), 'detail' => $season['date']->locale(app()->getLocale())->translatedFormat('j F'), 'action' => __('Explore gifts'), 'url' => route('products.index', ['occasion' => $season['occasion']->slug]), 'kind' => 'occasion', 'asset' => 'occasion-'.$season['occasion']->slug, 'model' => $season['occasion']]);
    }
    if ($newStore) {
        $slides->push(['title' => $newStore->name, 'detail' => __('New on toGift'), 'action' => __('Visit store'), 'url' => route('stores.show', $newStore), 'kind' => 'store', 'asset' => 'store-'.$newStore->slug, 'model' => $newStore]);
    }
    $wishSlide = ['title' => $activity['wishCount'] ? __('Share your wishlist') : __('Add your first wish'), 'detail' => null, 'action' => $activity['wishCount'] ? __('My wishlist') : __('Discover gifts'), 'url' => $activity['wishCount'] ? route('wishlist.index') : route('products.index'), 'kind' => 'wishlist', 'asset' => 'wishlist', 'model' => null];
    if ($activity['wishCount']) $slides->push($wishSlide); else $slides->prepend($wishSlide);
    if ($slides->count() === 1 && $activity['suggestions']->isNotEmpty()) {
        $product = $activity['suggestions']->first();
        $slides->push(['title' => __($product->name), 'detail' => __('Discover gifts'), 'action' => __('View gift'), 'url' => route('products.show', $product), 'kind' => 'product', 'asset' => 'product-'.$product->slug, 'model' => $product]);
    }
@endphp
<section class="home-v2-inner personal-news" aria-label="{{ __("What's new") }}" data-personal-news>
    <div class="personal-news__track" id="personal-news-track">
        @foreach($slides as $slide)
            <article class="personal-news__slide personal-news__slide--{{ $slide['kind'] }}" data-news-slide>
                <div class="personal-news__copy">
                    @if($slide['detail'])<span class="personal-news__detail">{{ $slide['detail'] }}</span>@endif
                    <h2>{{ $slide['title'] }}</h2>
                    <a class="personal-news__action" href="{{ $slide['url'] }}">{{ $slide['action'] }} <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                </div>
                <div class="personal-news__media" aria-hidden="true">
                    @if(is_file(public_path('images/home-news/'.$slide['asset'].'.webp')))
                        <img src="{{ asset('images/home-news/'.$slide['asset'].'.webp') }}" alt="" width="900" height="450" @unless($loop->first) loading="lazy" @endunless>
                    @elseif($slide['kind'] === 'occasion')
                        <x-home-v2-occasion-media :occasion="$slide['model']" />
                    @elseif($slide['kind'] === 'store')
                        <x-home-v2-store-media :store="$slide['model']" />
                    @elseif($slide['kind'] === 'product')
                        <x-home-v2-product-media :product="$slide['model']" />
                    @elseif(is_file(public_path('images/home-v2/gift.jpg')))
                        <img src="{{ asset('images/home-v2/gift.jpg') }}" alt="" width="1280" height="720" @unless($loop->first) loading="lazy" @endunless>
                    @else
                        <i class="bi bi-gift" aria-hidden="true"></i>
                    @endif
                </div>
            </article>
        @endforeach
    </div>
    @if($slides->count() > 1)
        <div class="personal-news__controls" data-news-controls hidden>
            <button type="button" data-news-prev aria-label="{{ __('Previous') }}" aria-controls="personal-news-track"><i class="bi bi-chevron-left" aria-hidden="true"></i></button>
            @foreach($slides as $slide)
                <button type="button" class="personal-news__dot" data-news-dot="{{ $loop->index }}" aria-label="{{ $slide['title'] }}" aria-controls="personal-news-track" @if($loop->first) aria-current="true" @endif></button>
            @endforeach
            <button type="button" data-news-next aria-label="{{ __('Next') }}" aria-controls="personal-news-track"><i class="bi bi-chevron-right" aria-hidden="true"></i></button>
            <button type="button" data-news-pause data-pause-label="{{ __('Pause slideshow') }}" data-play-label="{{ __('Play slideshow') }}" aria-label="{{ __('Pause slideshow') }}"><i class="bi bi-pause-fill" aria-hidden="true"></i></button>
        </div>
    @endif
</section>
