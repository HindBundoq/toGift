<x-layouts.app :title="__('Occasions')">
    <div class="container container-wide occasion-page discover-page mvp-occasion-page">
        <header class="discover-page__header">
            <h1 id="occasion-page-title">{{ __('Occasions') }}</h1>
        </header>
        @if($public->isNotEmpty())
            <section class="occasion-page-section" aria-labelledby="occasion-browse-title">
                <h2 id="occasion-browse-title" class="visually-hidden">{{ __('Shop by occasion') }}</h2>
                <div>
                    <div class="occasion-grid occasion-grid--editorial">
                        @foreach($public->sortBy(fn ($occasion) => $occasion->nextDate()?->timestamp ?? PHP_INT_MAX) as $occasion)
                            <a class="occasion-grid-card {{ $selected?->id === $occasion->id ? 'is-selected' : '' }}"
                               href="{{ route('occasions.index', ['season' => $occasion->slug]) }}#occasion-gifts"
                               @if($selected?->id === $occasion->id) aria-current="true" @endif>
                                <span class="home-season-card__media"><x-occasion-art :occasion="$occasion" /></span>
                                @if($loop->first && $occasion->nextDate())
                                    <span class="occasion-grid-card__upcoming">{{ __('Next occasion') }}</span>
                                @endif
                                <span class="occasion-grid-card__body">
                                    <span class="occasion-grid-card__name">{{ __($occasion->name) }}</span>
                                    <small class="occasion-grid-card__date">@if($occasion->slug === 'graduation-season')
                                        {{ __('Seasonal') }}
                                    @elseif(in_array($occasion->slug, ['ramadan', 'eid-al-fitr', 'eid-al-adha']))
                                        {{ $occasion->nextDate()?->locale(app()->getLocale())->translatedFormat('j F Y') ?? __('Date to be confirmed') }}
                                        @if($occasion->nextDate()) · {{ __('Estimated date') }} @endif
                                    @else
                                        {{ $occasion->nextDate()?->locale(app()->getLocale())->translatedFormat('j F Y') ?? __('Date to be confirmed') }}
                                    @endif</small>
                                    <i class="bi bi-arrow-up-{{ app()->getLocale() === 'ar' ? 'left' : 'right' }} occasion-grid-card__open" aria-hidden="true"></i>
                                </span>
                            </a>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        {{-- Seasonal by default, or shown after an explicit occasion selection. --}}
        @if($selected)
            <section id="occasion-gifts" class="occasion-page-section home-products" aria-labelledby="occasion-gifts-title">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
                    <h2 class="h4 mb-0" id="occasion-gifts-title">
                        {{ __('Gift picks for :occasion', ['occasion' => __($selected->name)]) }}
                    </h2>
                    @if($gifts->isNotEmpty())
                        <a class="fw-semibold" href="{{ route('products.index', ['occasion' => $selected->slug]) }}">
                            {{ __('View all gifts') }} <i class="bi bi-arrow-{{ app()->getLocale() === 'ar' ? 'left' : 'right' }}" aria-hidden="true"></i>
                        </a>
                    @endif
                </div>

                @if($gifts->isNotEmpty())
                    <div class="row g-3 g-lg-4">
                        @foreach($gifts as $product)
                            <div class="col-6 col-lg-3"><x-discover-card :product="$product" :wished="in_array($product->id, $wishedIds)" /></div>
                        @endforeach
                    </div>
                @else
                    <div class="occasion-no-gifts flex-wrap">
                        <i class="bi bi-gift" aria-hidden="true"></i>
                        <p class="mb-0 flex-grow-1">{{ __('No gifts have been listed for this occasion yet.') }}</p>
                        <a class="btn btn-outline-primary" href="{{ route('products.index') }}">{{ __('Explore gifts') }}</a>
                    </div>
                @endif
            </section>
        @endif

        @if($stores->isNotEmpty())
            <section class="occasion-page-section" aria-labelledby="occasion-stores-title">
                <div class="d-flex justify-content-between align-items-end flex-wrap gap-2 mb-3">
                    <div>
                        <h2 class="section-title mb-0" id="occasion-stores-title">{{ __('Stores for this occasion') }}</h2>
                    </div>
                    <a class="fw-semibold" href="{{ route('stores.index') }}">{{ __('All stores') }} <i class="bi bi-arrow-{{ app()->getLocale() === 'ar' ? 'left' : 'right' }}" aria-hidden="true"></i></a>
                </div>
                <div class="row g-3">
                    @foreach($stores as $store)
                        <div class="col-sm-6 col-lg-3">
                            @include('pages.public.stores._card', ['store' => $store])
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

    </div>
</x-layouts.app>
