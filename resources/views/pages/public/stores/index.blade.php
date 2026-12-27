<x-layouts.app :title="__('Stores')">
    <section class="container container-wide stores-directory" aria-labelledby="stores-title">
        <div class="stores-directory__toolbar">
            <div class="stores-directory__heading">
                <h1 id="stores-title">{{ __('Explore stores') }}</h1>
                <span class="stores-directory__count">{{ __(':count stores found', ['count' => $stores->total()]) }}</span>
            </div>
            <form class="stores-directory__filters" method="GET" action="{{ route('stores.index') }}">
                <label for="store-query" class="visually-hidden">{{ __('Search stores') }}</label>
                <div class="stores-directory__search">
                    <i class="bi bi-search" aria-hidden="true"></i>
                    <input class="form-control" type="search" id="store-query" name="q" maxlength="80" dir="auto"
                           value="{{ $filters['q'] ?? '' }}" placeholder="{{ __('Search stores') }}">
                </div>
                <label for="store-category" class="visually-hidden">{{ __('Category') }}</label>
                <select class="form-select" id="store-category" name="category">
                    <option value="">{{ __('All categories') }}</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->slug }}" @selected(($filters['category'] ?? '') === $category->slug)>{{ __($category->name) }}</option>
                    @endforeach
                </select>
                <button type="submit" class="btn discover-apply">{{ __('Search') }}</button>
                @if(!empty($filters['q']) || !empty($filters['category']) || !empty($filters['governorate']))
                    <a href="{{ route('stores.index') }}" class="btn discover-clear">{{ __('Clear all') }}</a>
                @endif
            </form>
        </div>

        @if($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif
        @if($stores->isEmpty())
            <x-empty icon="shop" :title="__('No matching stores')" :text="__('Try another search.')" />
        @else
            <div class="stores-directory__grid">
                @foreach($stores as $store)
                    <div class="stores-directory__item" style="--store-delay: {{ ($loop->index % 8) * 35 }}ms">
                        @include('pages.public.stores._card', ['store' => $store])
                    </div>
                @endforeach
            </div>
            @if($stores->hasPages())
                @php
                    $firstPage = max(1, $stores->currentPage() - 1);
                    $lastPage = min($stores->lastPage(), $stores->currentPage() + 1);
                @endphp
                <nav class="discover-page-pagination stores-directory__pagination" aria-label="{{ __('Page navigation') }}">
                    <span class="visually-hidden">{{ strtr(__('Page :current of :last'), [':current' => $stores->currentPage(), ':last' => $stores->lastPage()]) }}</span>
                    @if($stores->previousPageUrl())
                        <a class="discover-page-pagination__control" href="{{ $stores->previousPageUrl() }}" rel="prev" aria-label="{{ __('Previous') }}"><i class="bi bi-chevron-{{ app()->getLocale() === 'ar' ? 'right' : 'left' }}" aria-hidden="true"></i></a>
                    @else
                        <span class="discover-page-pagination__control is-disabled" aria-hidden="true"><i class="bi bi-chevron-{{ app()->getLocale() === 'ar' ? 'right' : 'left' }}"></i></span>
                    @endif
                    @if($firstPage > 1)
                        <a class="discover-page-pagination__number" href="{{ $stores->url(1) }}">1</a>
                        @if($firstPage > 2)<span class="discover-page-pagination__ellipsis" aria-hidden="true">…</span>@endif
                    @endif
                    @for($page = $firstPage; $page <= $lastPage; $page++)
                        @if($page === $stores->currentPage())
                            <span class="discover-page-pagination__number is-current" aria-current="page">{{ $page }}</span>
                        @else
                            <a class="discover-page-pagination__number" href="{{ $stores->url($page) }}">{{ $page }}</a>
                        @endif
                    @endfor
                    @if($lastPage < $stores->lastPage())
                        @if($lastPage < $stores->lastPage() - 1)<span class="discover-page-pagination__ellipsis" aria-hidden="true">…</span>@endif
                        <a class="discover-page-pagination__number" href="{{ $stores->url($stores->lastPage()) }}">{{ $stores->lastPage() }}</a>
                    @endif
                    @if($stores->nextPageUrl())
                        <a class="discover-page-pagination__control" href="{{ $stores->nextPageUrl() }}" rel="next" aria-label="{{ __('Next') }}"><i class="bi bi-chevron-{{ app()->getLocale() === 'ar' ? 'left' : 'right' }}" aria-hidden="true"></i></a>
                    @else
                        <span class="discover-page-pagination__control is-disabled" aria-hidden="true"><i class="bi bi-chevron-{{ app()->getLocale() === 'ar' ? 'left' : 'right' }}"></i></span>
                    @endif
                </nav>
            @endif
        @endif
    </section>
</x-layouts.app>
