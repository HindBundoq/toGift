<x-layouts.app :hero-nav="true" nav-tone="dark">
    {{-- Video hero: the neutral surface is the fallback when no video is installed. --}}
    <section class="hero" aria-labelledby="hero-title">
        <div class="wishly-hero" data-nav-hero>
            @if(is_file(public_path('videos/togift-commercial.mp4')))
                <video class="wishly-hero__video" data-hero-video autoplay muted loop playsinline preload="none" aria-hidden="true"
                       src="{{ asset('videos/togift-commercial.mp4') }}"></video>
            @endif

            <div class="wishly-hero__content">
                <p class="wishly-hero__eyebrow">{{ __('More than just a gift') }}</p>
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

            <a class="wishly-hero__scroll" href="#new-title" aria-label="{{ __('Scroll to explore') }}">
                <span aria-hidden="true"></span>
            </a>

        </div>

    </section>

    @auth
        @if(auth()->user()->isPersonal())
            <section class="home-section suggested-people container container-wide {{ $suggestedPeople->isEmpty() ? 'suggested-people--empty' : '' }}"
                     @if($suggestedPeople->isNotEmpty()) aria-labelledby="suggested-people-title" @else aria-label="{{ __('Find more people') }}" @endif data-suggested-people>
                @if($suggestedPeople->isNotEmpty())
                    <h2 class="section-title suggested-people__title" id="suggested-people-title">{{ __('Suggested people') }}</h2>
                @endif
                <div class="suggested-people__track" role="region" aria-label="{{ $suggestedPeople->isNotEmpty() ? __('Suggested people') : __('Find more people') }}">
                    @foreach($suggestedPeople as $person)
                        @php($mutuals = $person->followers->take(2))
                        @php($avatarUrl = \App\Support\ImageStore::url($person->avatar_path))
                        <article class="suggested-person">
                            <div class="suggested-person__identity">
                                <a class="suggested-person__avatar" href="{{ route('profiles.show', $person) }}" aria-label="{{ __('View :name profile', ['name' => $person->full_name]) }}">
                                    @if($avatarUrl)
                                        <img src="{{ $avatarUrl }}" alt="" width="64" height="64" loading="lazy">
                                    @else
                                        <span aria-hidden="true">{{ mb_substr($person->first_name, 0, 1) }}{{ mb_substr($person->last_name, 0, 1) }}</span>
                                    @endif
                                </a>
                                <div class="suggested-person__details">
                                    <a class="suggested-person__name" href="{{ route('profiles.show', $person) }}">{{ $person->full_name }}</a>
                                    <span class="suggested-person__username">{{ '@'.$person->username }}</span>
                                </div>
                            </div>
                            <p class="suggested-person__reason">
                                @if($mutuals->count() > 1)
                                    {{ __('Followed by :first and :second', ['first' => $mutuals[0]->full_name, 'second' => $mutuals[1]->full_name]) }}
                                @elseif($mutuals->isNotEmpty())
                                    {{ __('Followed by :name', ['name' => $mutuals->first()->full_name]) }}
                                @else
                                    {{ __('Suggested for you') }}
                                @endif
                            </p>
                            <form class="suggested-person__follow" method="POST" action="{{ route('follows.store', $person) }}" data-suggested-follow>
                                @csrf
                                <button class="btn btn-sm btn-primary" type="submit" data-follow-label="{{ __('Follow') }}" data-following-label="{{ __('Following') }}">
                                    <i class="bi bi-person-plus" aria-hidden="true"></i><span>{{ __('Follow') }}</span>
                                </button>
                                <span class="suggested-person__error" data-follow-error data-fallback="{{ __('Could not follow this person.') }}" role="status" hidden></span>
                            </form>
                        </article>
                    @endforeach
                    <button class="suggested-people__search" type="button" data-open-people-search>
                        <span class="suggested-people__search-icon"><i class="bi bi-search" aria-hidden="true"></i></span>
                        <span>{{ __('Find more people') }}</span>
                    </button>
                </div>
            </section>
        @endif
    @endauth

    @guest
        <section class="how-it-works" aria-labelledby="how-it-works-title">
            <div class="container container-wide">
                <header class="how-it-works__intro" data-reveal>
                    <h2 class="section-title" id="how-it-works-title">{{ __('From a wish to a smile.') }}</h2>
                </header>

                <ol class="how-it-works__journey">
                    <svg class="how-it-works__connector" viewBox="0 0 1000 100" preserveAspectRatio="none" aria-hidden="true">
                        <path d="M12 58 C150 12 235 12 375 48 S610 86 750 47 S900 15 988 42" />
                    </svg>
                    @foreach([
                        ['01', 'images/how-it-works/step-01-wishlist.webp', 'Make a wish', 'Create a wishlist filled with things you love.'],
                        ['02', 'images/how-it-works/step-02-connect.webp', 'Connect', 'Find and follow your favorite people.'],
                        ['03', 'images/how-it-works/step-03-gifting.webp', 'Send a gift', 'Give a gift yourself or contribute together with friends.'],
                        ['04', 'images/how-it-works/step-04-joy.webp', 'Share the joy', 'Make someone\'s wish come true.'],
                    ] as [$number, $image, $title, $description])
                        <li class="how-it-works__step how-it-works__step--{{ $number }}" data-reveal>
                            <span class="how-it-works__photo">
                                <img src="{{ asset($image) }}" alt="" width="320" height="200" loading="lazy">
                                <span class="how-it-works__number">{{ $number }}</span>
                            </span>
                            <h3>{{ __($title) }}</h3>
                            <p>{{ __($description) }}</p>
                        </li>
                    @endforeach
                </ol>

                <div class="how-it-works__action" data-reveal>
                    <a class="btn how-it-works__cta" href="{{ route('register') }}">{{ __('Make your first wish') }} <i class="bi bi-arrow-up-right" aria-hidden="true"></i></a>
                </div>
            </div>
        </section>
    @endguest

    @if($occasions->isNotEmpty())
        <section class="home-section container container-wide shop-occasions" aria-labelledby="occasion-title">
            <div class="shop-occasions__head">
                <h2 class="section-title mb-0" id="occasion-title">{{ __('Shop by occasion') }}</h2>
                <a href="{{ route('occasions.index') }}" class="home-all-occasions">{{ __('All occasions') }} <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
            </div>

            <div class="shop-occasions__grid">
                @foreach($occasions as $occasion)
                    <a class="shop-occasion" href="{{ route('products.index', ['occasion' => $occasion->slug]) }}">
                        <span class="shop-occasion__media">
                            <x-occasion-art :occasion="$occasion" />
                            {{-- Optional loop: videos/occasions/{slug}.webm or .mp4. Nothing renders without a file. --}}
                            @php($loops = array_filter(['webm', 'mp4'], fn ($type) => is_file(public_path('videos/occasions/'.$occasion->slug.'.'.$type))))
                            @if($loops)
                                <video muted loop playsinline preload="none" aria-hidden="true" data-occasion-video>
                                    @foreach($loops as $type)
                                        <source src="{{ asset('videos/occasions/'.$occasion->slug.'.'.$type) }}" type="video/{{ $type }}">
                                    @endforeach
                                </video>
                            @endif
                        </span>
                        <span>{{ __($occasion->name) }}</span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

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

    <section class="home-section home-products container container-wide" aria-labelledby="new-title">
        <div class="d-flex justify-content-between align-items-end gap-3 mb-4">
            <h2 class="section-title mb-0" id="new-title">{{ __('Discover gifts') }}</h2>
            <a href="{{ route('products.index') }}" class="home-products__view-all">{{ __('View all') }} <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
        </div>
        @if($featured->isEmpty())
            <x-empty :title="__('Gifts are on their way')" :text="__('Check back soon.')" />
        @else
            <div class="row g-3 g-lg-4 home-products__grid">
                @foreach($featured as $product)
                    <div class="col-6 col-lg-3"><x-gift-card :product="$product" class="home-gift-card" :show-ribbon="false" /></div>
                @endforeach
            </div>
        @endif
    </section>

    @if($stores->isNotEmpty())
        <section class="home-section container container-wide" aria-labelledby="stores-title">
            <div class="d-flex align-items-end justify-content-between gap-3 mb-4">
                <h2 class="section-title mb-0" id="stores-title">{{ __('Discover local stores') }}</h2>
                <a href="{{ route('stores.index') }}" class="fw-semibold text-nowrap">{{ __('All stores') }} <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
            </div>
            <div class="home-stores">
                @foreach($stores as $store)
                    <x-home-store-card :store="$store" />
                @endforeach
            </div>
        </section>
    @endif

    @if($activity !== null)
        @include('pages.user._home-activity', $activity)
    @endif

    @guest
        <section class="home-vendor-wrap container container-wide">
            <div class="home-vendor">
                <h2>{{ __('Turn your products into someone\'s next wish') }}</h2>
                <p>{{ __('Reach new customers across Jordan and enjoy :days days free', ['days' => config('wishly.subscription.trial_days')]) }}</p>
                <a href="{{ route('vendor.apply') }}" class="btn">{{ __('Start selling') }}</a>
            </div>
        </section>
    @endguest
</x-layouts.app>
