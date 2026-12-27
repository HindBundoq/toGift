<x-layouts.app :hero-nav="true" nav-tone="dark">
    <div class="home-v2 {{ auth()->user()?->isPersonal() ? 'home-v2--personal' : '' }}" style="--home-hero-image: url('{{ asset('images/home-v2/hero.jpg') }}');">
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

            <a class="wishly-hero__scroll" href="{{ auth()->guest() ? '#how-it-works-title' : (auth()->user()?->isPersonal() ? ($activity['upcoming']->isNotEmpty() ? '#upcoming-title' : '#suggested-people') : '#new-title') }}" aria-label="{{ __('Scroll to explore') }}">
                <span aria-hidden="true"></span>
            </a>

        </div>

    </section>

    @if(auth()->user()?->isPersonal())
        @if($activity['upcoming']->isNotEmpty())
            @include('pages.user._home-upcoming', ['upcoming' => $activity['upcoming']])
        @endif
        <section class="home-v2-inner suggested-people {{ $suggestedPeople->isEmpty() ? 'suggested-people--empty' : '' }}" id="suggested-people"
                 @if($suggestedPeople->isNotEmpty()) aria-labelledby="suggested-people-title" @else aria-label="{{ __('Find people') }}" @endif data-suggested-people>
            <div class="home-v2-heading">
                @if($suggestedPeople->isNotEmpty())
                    <h2 id="suggested-people-title">{{ __($suggestedPeople->contains(fn ($person) => $person->mutual_followers_count > 0) ? 'People you may know' : 'Discover people') }}</h2>
                @endif
                <a class="home-v2-link" href="{{ route('people.index') }}">{{ __('Find people') }} <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
            </div>
            @if($suggestedPeople->isNotEmpty())
                <div class="suggested-people__track">
                    @foreach($suggestedPeople as $person)
                        <x-suggested-person :person="$person" />
                    @endforeach
                </div>
            @endif
        </section>
        @include('pages.user._home-activity', array_merge($activity, ['showGiftIdeas' => $recommendations->isEmpty()]))
    @endif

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
                                <path d="{{ $loop->first ? 'M 2 24 C 35 -1, 85 -1, 118 24' : 'M 2 6 C 35 31, 85 31, 118 6' }}" />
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

    @if($recommendations->isNotEmpty())
        <section class="home-section container container-wide" aria-labelledby="recommendations-title">
            <div class="mb-4">
                <p class="home-kicker mb-1">{{ __('Based on your saved gifts') }}</p>
                <h2 class="section-title mb-0" id="recommendations-title">{{ __('Picked for you') }}</h2>
            </div>
            <div class="row g-3 g-lg-4">
                @foreach($recommendations as $product)
                    <div class="col-6 col-lg-3"><x-gift-card :product="$product" :tag="__($product->category->name)" /></div>
                @endforeach
            </div>
        </section>
    @endif

    @if($occasions->isNotEmpty())
        @php($occasionFeature = $occasions->firstWhere('slug', 'birthday') ?? $occasions->first())
        <section class="home-v2-occasions" aria-labelledby="occasion-title">
            <a class="home-v2-occasions__feature" data-reveal href="{{ route('products.index', ['occasion' => $occasionFeature->slug]) }}">
                <x-home-v2-occasion-media :occasion="$occasionFeature" />
                <span class="home-v2-feature-caption">
                    <strong>{{ __($occasionFeature->name) }}</strong>
                    <span>{{ __('Explore gifts') }} <i class="bi bi-arrow-right" aria-hidden="true"></i></span>
                </span>
            </a>
            <div class="home-v2-occasions__index">
                <h2 id="occasion-title">{{ __('Shop by occasion') }}</h2>
                <a class="home-v2-link" href="{{ route('occasions.index') }}">{{ __('All occasions') }} <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                <div class="home-v2-occasions__list">
                    @foreach($occasions->reject(fn ($occasion) => $occasion->id === $occasionFeature->id) as $occasion)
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

    @guest
        <section class="home-v2-partner">
            <div class="home-v2-inner">
                <div class="home-v2-partner__box" data-reveal>
                <h2>{{ __('Turn your products into someone\'s next wish') }}</h2>
                <a href="{{ route('vendor.apply') }}" class="btn btn-primary">{{ __('Start selling') }}</a>
                </div>
            </div>
        </section>
    @endguest
    </div>
</x-layouts.app>
