@php
    $user = auth()->user();

    $personalPicks = $recommendations->reject(
        fn ($product) => $activity['followingProducts']->contains('id', $product->id)
    );

    $picks = $personalPicks->isNotEmpty()
        ? $personalPicks
        : $activity['suggestions'];
@endphp

<div class="home-personal" id="my-activity">

    @include('pages.user._home-news')

    @unless($user->canReceiveGifts())
        <section class="home-v2-inner home-personal-section"
                 aria-labelledby="delivery-title">

            <div class="home-personal-notice">
                <i class="bi bi-truck" aria-hidden="true"></i>

                <div>
                    <h2 id="delivery-title">
                        {{ __('Add delivery details') }}
                    </h2>

                    <p>
                        {{ __('Add your delivery details so friends can send you gifts. Your address stays private.') }}
                    </p>
                </div>

                <a href="{{ route('profile.edit') }}"
                   class="btn btn-outline-primary">
                    {{ __('Add details') }}
                </a>
            </div>

        </section>
    @endunless

    @if($activity['upcoming']->isNotEmpty() || $activity['groupGifts']->isNotEmpty())

        <div class="home-v2-inner personal-bento">

            @if($activity['upcoming']->isNotEmpty())
                @include('pages.user._home-upcoming', [
                    'upcoming' => $activity['upcoming']
                ])
            @endif

            @if($activity['groupGifts']->isNotEmpty())
                @include('pages.user._home-group-gifts', [
                    'groupGifts' => $activity['groupGifts']
                ])
            @endif

        </div>

    @endif

    @include('pages.user._home-activity', $activity)

    <section
        class="home-v2-inner suggested-people {{ $suggestedPeople->isEmpty() ? 'suggested-people--empty' : '' }}"
        id="suggested-people"
        @if($suggestedPeople->isNotEmpty())
            aria-labelledby="suggested-people-title"
        @else
            aria-label="{{ __('Find people') }}"
        @endif
        data-suggested-people>

        <div class="home-people-panel">

            <div class="home-v2-heading">

                @if($suggestedPeople->isNotEmpty())
                    <h2 id="suggested-people-title">
                        {{
                            __(
                                $suggestedPeople->contains(
                                    fn ($person) => $person->mutual_followers_count > 0
                                )
                                ? 'People you may know'
                                : 'Discover people'
                            )
                        }}
                    </h2>
                @endif

                <div class="home-people-controls">

                    <a class="home-v2-link"
                       href="{{ route('people.index') }}">
                        {{ __('Find people') }}
                        <i class="bi bi-arrow-right" aria-hidden="true"></i>
                    </a>

                    @if($suggestedPeople->isNotEmpty())

                        <div class="home-people-arrows"
                             data-people-arrows
                             hidden>

                            <button type="button"
                                    data-people-prev
                                    aria-label="{{ __('Previous') }}"
                                    aria-controls="home-people-track"
                                    disabled>
                                <i class="bi bi-chevron-left"
                                   aria-hidden="true"></i>
                            </button>

                            <button type="button"
                                    data-people-next
                                    aria-label="{{ __('Next') }}"
                                    aria-controls="home-people-track"
                                    disabled>
                                <i class="bi bi-chevron-right"
                                   aria-hidden="true"></i>
                            </button>

                        </div>

                    @endif

                </div>

            </div>

            @if($suggestedPeople->isNotEmpty())

                <div class="suggested-people__track"
                     id="home-people-track"
                     data-people-track
                     tabindex="0"
                     role="region"
                     aria-labelledby="suggested-people-title">

                    @foreach($suggestedPeople as $person)
                        <x-suggested-person :person="$person" />
                    @endforeach

                </div>

            @endif

        </div>

    </section>

    @if($activity['followingProducts']->isNotEmpty())

        <section class="home-v2-inner home-personal-section home-personal-picks"
                 aria-labelledby="following-stores-title">

            <div class="home-v2-heading">

                <h2 id="following-stores-title">
                    {{ __('New from stores you follow') }}
                </h2>

                <a class="home-v2-link"
                   href="{{ route('stores.index') }}">
                    {{ __('All stores') }}
                    <i class="bi bi-arrow-right" aria-hidden="true"></i>
                </a>

            </div>

            <div class="home-personal-picks__grid">

                @foreach($activity['followingProducts'] as $product)

                    <x-gift-card
                        :product="$product"
                        :show-ribbon="false"
                        :home-editorial="true"
                        class="home-personal-pick"
                    />

                @endforeach

            </div>

        </section>

    @endif

    @if($picks->isNotEmpty())

        <section class="home-v2-inner home-personal-section home-personal-picks"
                 aria-labelledby="recommendations-title">

            <div class="home-v2-heading">

                <h2 id="recommendations-title">
                    {{
                        $personalPicks->isNotEmpty()
                            ? __('Picked for you')
                            : __('Discover gifts')
                    }}
                </h2>

                <a class="home-v2-link"
                   href="{{ route('products.index') }}">

                    {{ __('View all') }}
                    <i class="bi bi-arrow-right" aria-hidden="true"></i>

                </a>

            </div>

            <div class="home-personal-picks__grid">

                @foreach($picks->take(4) as $product)

                    <x-gift-card
                        :product="$product"
                        :show-ribbon="false"
                        :home-editorial="true"
                        class="home-personal-pick"
                    />

                @endforeach

            </div>

        </section>

    @endif

</div>