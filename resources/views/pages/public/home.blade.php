<x-layouts.app :hero-nav="!(auth()->user()?->isPersonal())" nav-tone="dark">
    <div class="home-v2 {{ auth()->user()?->isPersonal() ? 'home-v2--personal' : '' }}" style="--home-hero-image: url('{{ asset('images/home-v2/hero.jpg') }}');">
    @unless(auth()->user()?->isPersonal())
    {{-- Video hero: the neutral surface is the fallback when no video is installed. --}}
    <section class="hero" aria-labelledby="hero-title">
        <div class="wishly-hero" data-nav-hero>
            @if(is_file(public_path('videos/togift-commercial.mp4')))
                <video class="wishly-hero__video" data-hero-video autoplay muted loop playsinline preload="none" aria-hidden="true"
                       src="{{ asset('videos/togift-commercial.mp4') }}" poster="{{ asset('images/home-v2/hero.jpg') }}"></video>
            @endif

            <div class="wishly-hero__content">
                <h1 id="hero-title"><span>{{ __('Less guessing.') }}</span> <span>{{ __('More meaning.') }}</span></h1>
                <p class="wishly-hero__description">
                    {{ __('Give them what they truly wish for.') }}
                </p>
                <div class="wishly-hero__actions d-flex flex-wrap gap-3">
                    @guest
                        <a href="{{ route('register') }}" class="btn btn-hero-primary btn-lg">{{ __('Create your wishlist') }}</a>
                    @else
                        @if(auth()->user()->isPersonal())
                            <a href="{{ route('wishlist.index') }}" class="btn btn-hero-primary btn-lg">{{ __('My wishlist') }}</a>
                        @endif
                    @endguest
                    <a href="{{ route('products.index') }}" class="btn btn-hero-secondary btn-lg">{{ __('Explore gifts') }}</a>
                </div>
            </div>

            <a class="wishly-hero__scroll" href="{{ auth()->guest() ? '#how-it-works-title' : (auth()->user()?->isPersonal() ? '#my-activity' : '#new-title') }}" aria-label="{{ __('Scroll to explore') }}">
                <span aria-hidden="true"></span>
            </a>

        </div>

    </section>

    @endunless

    @if(auth()->user()?->isPersonal())
        @include('pages.user._home-personal')
    @else

    @guest
        <section class="home-v2-story" id="how-it-works-title" aria-labelledby="home-journey-heading">
            <h2 class="visually-hidden" id="home-journey-heading">{{ __('From a wish to a smile.') }}</h2>
            <ol class="home-v2-story__scenes">
                @foreach([
                    ['connect', 'Connect', 'Create your wishlist and find wishes of people you love.'],
                    ['gift', 'Send a gift', 'Give it yourself or together.'],
                    ['joy', 'Share the joy', 'Make their wish come true.'],
                ] as [$image, $title, $description])
                    <li data-reveal>
                        <span class="home-v2-story__number" aria-hidden="true">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                        @unless($loop->last)
                            <svg class="home-v2-story__path" viewBox="0 0 120 30" preserveAspectRatio="none" aria-hidden="true" focusable="false">
                                <path d="M 2 24 C 35 -1, 85 -1, 118 24" />
                            </svg>
                        @endunless
                        <img src="{{ asset('images/home-v2/'.$image.'.jpg') }}" alt="" width="1280" height="720" loading="lazy" decoding="async">
                        <div>
                            <h3 @if($image === 'gift') id="together-title" @endif>{{ __($title) }}</h3>
                            <p>{{ __($description) }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>
        </section>

    <section class="home-v2-stats" aria-label="{{ __('toGift community') }}">
        @foreach($homeStats as $label => $count)
            <div class="home-v2-stats__item">
                <strong data-count="{{ $count }}" aria-hidden="true">{{ number_format($count) }}</strong>
                <span class="visually-hidden">{{ number_format($count) }}</span>
                <span>{{ __($label) }}</span>
            </div>
        @endforeach
    </section>
    @endguest

    @if($occasions->isNotEmpty())
        <section class="home-v2-occasions" aria-labelledby="occasion-title">
            @if($occasionFeature)
            <a class="home-v2-occasions__feature" data-reveal href="{{ route('products.index', ['occasion' => $occasionFeature->slug]) }}">
                <x-home-v2-occasion-media :occasion="$occasionFeature" />
                <span class="home-v2-feature-caption">
                    <strong>{{ __($occasionFeature->name) }}</strong>
                    <span>{{ __('Explore gifts') }} <i class="bi bi-arrow-right" aria-hidden="true"></i></span>
                </span>
            </a>
            @else
                <a class="home-v2-occasions__feature" href="{{ route('products.index') }}">
                    <span class="home-v2-feature-caption">
                        <strong>{{ __('Discover gifts') }}</strong>
                        <span>{{ __('Explore gifts') }} <i class="bi bi-arrow-right" aria-hidden="true"></i></span>
                    </span>
                </a>
            @endif
            <div class="home-v2-occasions__index">
                <h2 id="occasion-title">{{ __('Shop by occasion') }}</h2>
                <a class="home-v2-link" href="{{ route('occasions.index') }}">{{ __('All occasions') }} <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                <div class="home-v2-occasions__list">
                    @foreach($occasions->reject(fn ($occasion) => $occasion->id === $occasionFeature?->id) as $occasion)
                        <a class="home-v2-occasion-row" data-reveal href="{{ route('products.index', ['occasion' => $occasion->slug]) }}">
                            <x-home-v2-occasion-media :occasion="$occasion" />
                            <span>{{ __($occasion->name) }}</span>
                            <i class="bi bi-arrow-right" aria-hidden="true"></i>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <section class="home-v2-gifts" aria-labelledby="new-title">
        <div class="home-v2-inner">
            <div class="home-v2-heading" data-reveal>
                <h2 id="new-title">{{ __('Discover gifts') }}</h2>
                <a class="home-v2-link" href="{{ route('products.index') }}">{{ __('View all') }} <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
            </div>
            @if($featured->isEmpty())
                <x-empty :title="__('Gifts are on their way')" :text="__('Check back soon.')" />
            @else
                <div data-reveal class="home-v2-gifts__layout {{ $featured->count() === 1 ? 'home-v2-gifts__layout--single' : '' }}">
                    <x-gift-card :product="$featured->first()" class="home-v2-gift-feature" :show-ribbon="false" :home-editorial="true" />
                    @if($featured->count() > 1)
                        <div class="home-v2-gifts__list">
                            @foreach($featured->skip(1) as $product)
                                <x-gift-card :product="$product" class="home-v2-gift-row" :show-ribbon="false" :home-editorial="true" />
                            @endforeach
                        </div>
                    @endif
                </div>
            @endif
        </div>
    </section>

    @if($stores->isNotEmpty())
        <section class="home-v2-stores" aria-labelledby="stores-title">
            <div class="home-v2-inner">
                <div class="home-v2-heading" data-reveal>
                    <h2 id="stores-title">{{ __('Discover local stores') }}</h2>
                    <a class="home-v2-link" href="{{ route('stores.index') }}">{{ __('All stores') }} <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                </div>
                <div class="home-v2-stores__gallery">
                    @foreach($stores as $store)
                        <a class="home-v2-store-card" data-reveal href="{{ route('stores.show', $store) }}">
                            <x-home-v2-store-media :store="$store" />
                            <span class="home-v2-store-card__caption">
                                <span class="home-v2-store-card__identity">
                                    <strong dir="auto">{{ $store->name }}</strong>
                                </span>
                                <i class="bi bi-arrow-right home-v2-store-card__arrow" aria-hidden="true"></i>
                                <span class="visually-hidden">{{ __('Visit store') }}</span>
                            </span>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @if(auth()->guest() || auth()->user()?->isPersonal())
        <section class="home-v2-partner">
            <div class="home-v2-inner">
                <div class="home-v2-partner__box" data-reveal>
                <h2>{{ __('Turn your products into someone\'s next wish') }}</h2>
                <a href="{{ route('vendor.apply') }}" class="btn btn-primary">{{ __('Start selling') }}</a>
                </div>
            </div>
        </section>
    @endif
    @endif
    </div>
</x-layouts.app>
