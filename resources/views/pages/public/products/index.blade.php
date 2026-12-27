<x-layouts.app :title="__('Discover gifts')">
    <div class="container container-wide discover-page">
        <header class="discover-page__header">
            <h1 id="discover-title">{{ __('Discover gifts') }}</h1>
            <div class="discover-page__actions">
                <a href="{{ route('gift-finder.index') }}" class="btn discover-action"><i class="bi bi-stars" aria-hidden="true"></i> {{ __('Gift Finder') }}</a>
                <a href="{{ route('gift-comparison.index') }}" class="btn discover-action"><i class="bi bi-columns-gap" aria-hidden="true"></i> {{ __('Compare gifts') }}</a>
            </div>
        </header>

        <form class="discover-search" method="GET" action="{{ route('products.index') }}" role="search">
            <label class="visually-hidden" for="discover-q">{{ __('Search gifts') }}</label>
            <i class="bi bi-search" aria-hidden="true"></i>
            <input id="discover-q" name="q" type="search" dir="auto" maxlength="80"
                   value="{{ $filters['q'] ?? '' }}" placeholder="{{ __('Search a gift or store') }}">
            @foreach(['category', 'occasion', 'store', 'min', 'max', 'sort'] as $key)
                @if(!empty($filters[$key]))<input type="hidden" name="{{ $key }}" value="{{ $filters[$key] }}">@endif
            @endforeach
            <button type="submit" class="btn">{{ __('Search') }}</button>
        </form>

        <div class="discover-catalog">
            <aside class="discover-catalog__filters" aria-label="{{ __('Filters') }}">
                <button class="btn discover-filter-toggle d-lg-none" type="button" data-bs-toggle="offcanvas"
                        data-bs-target="#discover-filter-drawer" aria-controls="discover-filter-drawer">
                    <i class="bi bi-sliders" aria-hidden="true"></i> {{ __('Filters') }}
                </button>
                <div class="offcanvas-lg offcanvas-start discover-filter-drawer" tabindex="-1" id="discover-filter-drawer"
                     aria-label="{{ __('Filters') }}">
                    <div class="offcanvas-header d-lg-none">
                        <h2 class="offcanvas-title" id="discover-filter-title">{{ __('Filters') }}</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="{{ __('Close') }}"></button>
                    </div>
                    <div class="offcanvas-body">
                        <form id="discover-filters" method="GET" action="{{ route('products.index') }}">
                            @if(!empty($filters['q']))<input type="hidden" name="q" value="{{ $filters['q'] }}">@endif
                            <input type="hidden" id="discover-sort-value" name="sort" value="{{ $filters['sort'] ?? 'newest' }}">
                            @if($errors->any())
                                <div class="alert alert-danger" role="alert">
                                    @foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach
                                </div>
                            @endif
                            <div class="discover-filter-panel">
                                <div class="discover-filter-panel__heading">
                                    <h2 id="discover-filter-title-desktop">{{ __('Filters') }}</h2>
                                    <a href="{{ route('products.index') }}">{{ __('Clear all') }}</a>
                                </div>

                                <details class="discover-filter-group" open>
                                    <summary>{{ __('Category') }} <i class="bi bi-chevron-down" aria-hidden="true"></i></summary>
                                    <label class="visually-hidden" for="discover-category">{{ __('Category') }}</label>
                                    <select name="category" id="discover-category" class="form-select">
                                        <option value="">{{ __('All gifts') }}</option>
                                        @foreach($categories as $category)
                                            <option value="{{ $category->slug }}" @selected(($filters['category'] ?? '') === $category->slug)>{{ __($category->name) }}</option>
                                        @endforeach
                                    </select>
                                </details>

                                <details class="discover-filter-group" @if(!empty($filters['occasion'])) open @endif>
                                    <summary>{{ __('Occasion') }} <i class="bi bi-chevron-down" aria-hidden="true"></i></summary>
                                    <label class="visually-hidden" for="discover-occasion">{{ __('Occasion') }}</label>
                                    <select name="occasion" id="discover-occasion" class="form-select">
                                        <option value="">{{ __('Any occasion') }}</option>
                                        @foreach($occasions as $occasion)
                                            <option value="{{ $occasion->slug }}" @selected(($filters['occasion'] ?? '') === $occasion->slug)>{{ __($occasion->name) }}</option>
                                        @endforeach
                                    </select>
                                </details>

                                <details class="discover-filter-group" @if(!empty($filters['store'])) open @endif>
                                    <summary>{{ __('Store') }} <i class="bi bi-chevron-down" aria-hidden="true"></i></summary>
                                    <label class="visually-hidden" for="discover-store">{{ __('Store') }}</label>
                                    <select name="store" id="discover-store" class="form-select">
                                        <option value="">{{ __('Any store') }}</option>
                                        @foreach($stores as $store)
                                            <option value="{{ $store->slug }}" @selected(($filters['store'] ?? '') === $store->slug)>{{ $store->name }}</option>
                                        @endforeach
                                    </select>
                                </details>

                                <details class="discover-filter-group" @if(isset($filters['min']) || isset($filters['max'])) open @endif>
                                    <summary>{{ __('Price (JOD)') }} <i class="bi bi-chevron-down" aria-hidden="true"></i></summary>
                                    <div class="row g-2">
                                        <div class="col-6">
                                            <label class="small" for="discover-min">{{ __('Min') }}</label>
                                            <input id="discover-min" type="number" name="min" min="0" step="0.001" value="{{ $filters['min'] ?? '' }}" class="form-control" placeholder="0">
                                        </div>
                                        <div class="col-6">
                                            <label class="small" for="discover-max">{{ __('Max') }}</label>
                                            <input id="discover-max" type="number" name="max" min="0" step="0.001" value="{{ $filters['max'] ?? '' }}" class="form-control" placeholder="100">
                                        </div>
                                    </div>
                                </details>

                                <div class="d-grid gap-2 discover-filter-actions">
                                    <button type="submit" class="btn discover-apply">{{ __('Apply filters') }}</button>
                                    <a href="{{ route('products.index') }}" class="btn discover-clear">{{ __('Clear all') }}</a>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </aside>

            <section class="discover-results" aria-labelledby="discover-results-title">
                <div class="discover-results-heading">
                    <p id="discover-results-title" class="discover-results-count">{{ __(':count gifts found', ['count' => $products->total()]) }}</p>
                    <div class="discover-sort">
                        <label for="discover-sort">{{ __('Sort by') }}</label>
                        <select id="discover-sort" form="discover-filters" class="form-select" onchange="document.getElementById('discover-sort-value').value = this.value; this.form.requestSubmit()">
                            <option value="newest" @selected(($filters['sort'] ?? 'newest') === 'newest')>{{ __('Newest') }}</option>
                            <option value="price_asc" @selected(($filters['sort'] ?? '') === 'price_asc')>{{ __('Price: low to high') }}</option>
                            <option value="price_desc" @selected(($filters['sort'] ?? '') === 'price_desc')>{{ __('Price: high to low') }}</option>
                        </select>
                    </div>
                </div>

                @if($products->isEmpty())
                    <x-empty icon="search-heart" :title="__('No gifts match those filters')" :text="__('Try another occasion or widen the price range.')">
                        <a href="{{ route('products.index') }}" class="btn discover-apply">{{ __('Show all gifts') }}</a>
                    </x-empty>
                @else
                    <div class="row g-3 g-xl-4 discover-product-grid">
                        @foreach($products as $product)
                            <div class="col-6 col-md-4 col-xl-3">
                                <x-discover-card :product="$product" :wished="in_array($product->id, $wishedIds)" />
                            </div>
                        @endforeach
                    </div>

                    @if($products->hasPages())
                        @php
                            $pageStart = max(1, $products->currentPage() - 1);
                            $pageEnd = min($products->lastPage(), $products->currentPage() + 1);
                        @endphp
                        <nav class="discover-page-pagination" aria-label="{{ __('Page navigation') }}">
                            <span class="visually-hidden">{{ strtr(__('Page :current of :last'), [':current' => $products->currentPage(), ':last' => $products->lastPage()]) }}</span>
                            @if($products->previousPageUrl())
                                <a class="discover-page-pagination__control" href="{{ $products->previousPageUrl() }}" rel="prev" aria-label="{{ __('Previous') }}"><i class="bi bi-chevron-{{ app()->getLocale() === 'ar' ? 'right' : 'left' }}" aria-hidden="true"></i></a>
                            @else
                                <span class="discover-page-pagination__control is-disabled" aria-hidden="true"><i class="bi bi-chevron-{{ app()->getLocale() === 'ar' ? 'right' : 'left' }}"></i></span>
                            @endif
                            @if($pageStart > 1)
                                <a class="discover-page-pagination__number" href="{{ $products->url(1) }}">1</a>
                                @if($pageStart > 2)<span class="discover-page-pagination__ellipsis" aria-hidden="true">…</span>@endif
                            @endif
                            @for($page = $pageStart; $page <= $pageEnd; $page++)
                                @if($page === $products->currentPage())
                                    <span class="discover-page-pagination__number is-current" aria-current="page">{{ $page }}</span>
                                @else
                                    <a class="discover-page-pagination__number" href="{{ $products->url($page) }}">{{ $page }}</a>
                                @endif
                            @endfor
                            @if($pageEnd < $products->lastPage())
                                @if($pageEnd < $products->lastPage() - 1)<span class="discover-page-pagination__ellipsis" aria-hidden="true">…</span>@endif
                                <a class="discover-page-pagination__number" href="{{ $products->url($products->lastPage()) }}">{{ $products->lastPage() }}</a>
                            @endif
                            @if($products->nextPageUrl())
                                <a class="discover-page-pagination__control" href="{{ $products->nextPageUrl() }}" rel="next" aria-label="{{ __('Next') }}"><i class="bi bi-chevron-{{ app()->getLocale() === 'ar' ? 'left' : 'right' }}" aria-hidden="true"></i></a>
                            @else
                                <span class="discover-page-pagination__control is-disabled" aria-hidden="true"><i class="bi bi-chevron-{{ app()->getLocale() === 'ar' ? 'left' : 'right' }}"></i></span>
                            @endif
                        </nav>
                    @endif
                @endif
            </section>
        </div>
    </div>
</x-layouts.app>
