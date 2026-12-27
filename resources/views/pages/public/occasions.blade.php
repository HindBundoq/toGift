<x-layouts.app :title="__('Occasions')">
    <div class="container container-wide occasion-page discover-page mvp-occasion-page" data-occasion-carousel>
        <header class="discover-page__header">
            <h1 id="occasion-page-title">{{ __('Occasions') }}</h1>
            @if($public->count() > 1)
                <div class="occasion-carousel__controls" data-occasion-controls hidden>
                    <button type="button" class="occasion-carousel__button" data-occasion-prev aria-controls="occasion-carousel-track" aria-label="{{ __('Previous') }}">
                        <i class="bi bi-chevron-{{ app()->getLocale() === 'ar' ? 'right' : 'left' }}" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="occasion-carousel__button" data-occasion-next aria-controls="occasion-carousel-track" aria-label="{{ __('Next') }}">
                        <i class="bi bi-chevron-{{ app()->getLocale() === 'ar' ? 'left' : 'right' }}" aria-hidden="true"></i>
                    </button>
                </div>
            @endif
        </header>
        @if($public->isNotEmpty())
            <section class="occasion-page-section" aria-labelledby="occasion-browse-title">
                <h2 id="occasion-browse-title" class="visually-hidden">{{ __('Shop by occasion') }}</h2>
                <div>
                    <div class="occasion-grid occasion-carousel__track" id="occasion-carousel-track" data-occasion-track tabindex="0" aria-label="{{ __('Shop by occasion') }}">
                        @foreach($public as $occasion)
                            <a class="occasion-grid-card {{ $selected?->id === $occasion->id ? 'is-selected' : '' }}"
                               href="{{ route('occasions.index', ['season' => $occasion->slug]) }}#occasion-gifts"
                               @if($selected?->id === $occasion->id) aria-current="true" @endif>
                                <span class="home-season-card__media"><x-occasion-art :occasion="$occasion" /></span>
                                <span class="occasion-grid-card__body">
                                    <span class="occasion-grid-card__name">{{ __($occasion->name) }}</span>
                                    <small class="occasion-carousel__date">@if($occasion->slug === 'graduation-season')
                                        {{ __('Seasonal') }}
                                    @elseif(in_array($occasion->slug, ['ramadan', 'eid-al-fitr', 'eid-al-adha']))
                                        {{ $occasion->nextDate()?->locale(app()->getLocale())->translatedFormat('j F Y') ?? __('Date to be confirmed') }}
                                        @if($occasion->nextDate()) · {{ __('Estimated date') }} @endif
                                    @else
                                        {{ $occasion->nextDate()?->locale(app()->getLocale())->translatedFormat('j F Y') ?? __('Date to be confirmed') }}
                                    @endif</small>
                                    <i class="bi bi-arrow-up-{{ app()->getLocale() === 'ar' ? 'left' : 'right' }} occasion-carousel__open" aria-hidden="true"></i>
                                </span>
                            </a>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        {{-- Real gift selection for the active occasion. --}}
        <section id="occasion-gifts" class="occasion-page-section home-products" aria-labelledby="occasion-gifts-title">
            <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
                <div>
                    <h2 class="section-title mb-1" id="occasion-gifts-title">
                        {{ $selected ? __('Gift picks for :occasion', ['occasion' => __($selected->name)]) : __('Gifts worth giving') }}
                    </h2>

                </div>
                <a class="fw-semibold" href="{{ route('products.index', $selected ? ['occasion' => $selected->slug] : []) }}">
                    {{ __('View all gifts') }} <i class="bi bi-arrow-{{ app()->getLocale() === 'ar' ? 'left' : 'right' }}" aria-hidden="true"></i>
                </a>
            </div>

            @if($gifts->isNotEmpty())
                <div class="row g-3 g-lg-4">
                    @foreach($gifts as $product)
                        <div class="col-6 col-lg-3"><x-discover-card :product="$product" :wished="in_array($product->id, $wishedIds)" /></div>
                    @endforeach
                </div>
            @else
                <div class="occasion-no-gifts">
                    <i class="bi bi-gift" aria-hidden="true"></i>
                    <p class="mb-0">{{ __('No gifts have been listed for this occasion yet.') }}</p>
                </div>
                @if($latest->isNotEmpty())
                    <h3 class="h5 mt-4 mb-3">{{ __('Other gifts to explore') }}</h3>
                    <div class="row g-3 g-lg-4">
                        @foreach($latest as $product)
                            <div class="col-6 col-lg-3"><x-discover-card :product="$product" :wished="in_array($product->id, $wishedIds)" /></div>
                        @endforeach
                    </div>
                @endif
            @endif

            <div class="occasion-budget mt-4">
                <span class="fw-bold">{{ __('Shop by budget') }}</span>
                @foreach([[null, 20, 'Under 20 JOD'], [20, 50, '20–50 JOD'], [50, null, '50+ JOD']] as [$min, $max, $label])
                    <a class="chip" href="{{ route('products.index', array_filter(['occasion' => $selected?->slug, 'min' => $min, 'max' => $max], fn ($value) => $value !== null)) }}">
                        {{ __($label) }}
                    </a>
                @endforeach
            </div>
        </section>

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
