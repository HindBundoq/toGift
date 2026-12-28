<x-layouts.owner :store="$store" :title="__('owner.products')">
    @php
        $view = $filters['view'] ?? 'table';
        $filterKeys = ['q', 'category', 'status', 'stock'];
        $hasFilters = collect($filterKeys)->contains(fn ($key) => !empty($filters[$key]));
        $listOptions = ['view' => $view, 'per_page' => $filters['per_page'] ?? 8, 'sort' => $filters['sort'] ?? 'newest'];
        $stockCards = [
            'total' => ['total', 'boxes', []],
            'active' => ['active_total', 'check-circle', ['status' => 'active']],
            'low' => ['low', 'exclamation-triangle', ['stock' => 'low']],
            'out' => ['out', 'x-circle', ['stock' => 'out']],
        ];
        $selectedCard = !empty($filters['q']) || !empty($filters['category']) ? null : match (true) {
            ($filters['status'] ?? '') === 'active' && empty($filters['stock']) => 'active',
            empty($filters['status']) && ($filters['stock'] ?? '') === 'low' => 'low',
            empty($filters['status']) && ($filters['stock'] ?? '') === 'out' => 'out',
            !$hasFilters => 'total',
            default => null,
        };
        $storeCanSell = $store->canSell();
    @endphp
    <div class="owner-catalog" data-owner-catalog>
        <header class="owner-catalog-heading owner-enter">
            <div>
                <h1>{{ __('owner.products') }}</h1>
            </div>
            <a href="{{ route('vendor.products.create') }}" class="btn btn-primary owner-catalog-add"><i class="bi bi-plus-lg" aria-hidden="true"></i> {{ __('owner_products.add') }}</a>
        </header>
        @unless($store->hasActiveSubscription())
            <div class="alert alert-warning">{{ __('owner_products.sub_notice') }} <a href="{{ route('vendor.subscription') }}">{{ __('owner_products.renew') }}</a></div>
        @endunless

        <nav class="owner-catalog-stats owner-enter" aria-label="{{ __('owner_products.stock') }}">
            @foreach($stockCards as $key => [$label, $icon, $query])
                <a class="owner-product-kpi owner-product-kpi-{{ $key }}" data-preserve-view
                   href="{{ route('vendor.products.index', array_merge($listOptions, $query)) }}"
                   @if($selectedCard === $key) aria-current="true" @endif>
                    <div class="owner-catalog-stat-top">
                        <span class="owner-catalog-stat-icon"><i class="bi bi-{{ $icon }}" aria-hidden="true"></i></span>
                        <i class="bi bi-chevron-right owner-catalog-chevron" aria-hidden="true"></i>
                    </div>
                    <strong class="owner-catalog-stat-value" data-count="{{ $counts[$key] }}">{{ $counts[$key] }}</strong>
                    <span>{{ __('owner_products.'.$label) }}</span>
                </a>
            @endforeach
        </nav>

        <section class="owner-catalog-panel owner-enter" aria-label="{{ __('owner.products') }}">
            <form method="GET" action="{{ route('vendor.products.index') }}" class="owner-product-filters" id="product-filters">
                <div class="owner-catalog-toolbar">
                    <div class="owner-product-search">
                        <i class="bi bi-search" aria-hidden="true"></i>
                        <label class="visually-hidden" for="product-search">{{ __('owner_products.search') }}</label>
                        <input id="product-search" name="q" type="search" class="form-control" value="{{ $filters['q'] ?? '' }}" placeholder="{{ __('owner_products.search') }}" maxlength="120">
                    </div>
                    <button type="submit" class="btn btn-primary owner-catalog-filter-button">{{ __('owner_products.apply') }}</button>
                    <div class="owner-view-switch" role="group" aria-label="{{ __('owner_products.view') }}">
                        @foreach(['table' => 'list-ul', 'grid' => 'grid'] as $mode => $icon)
                            <a href="{{ request()->fullUrlWithQuery(['view' => $mode]) }}" data-product-view="{{ $mode }}" aria-pressed="{{ $view === $mode ? 'true' : 'false' }}" class="btn" aria-label="{{ __('owner_products.'.$mode) }}" title="{{ __('owner_products.'.$mode) }}"><i class="bi bi-{{ $icon }}" aria-hidden="true"></i></a>
                        @endforeach
                    </div>
                </div>
                <div class="owner-catalog-filters">
                    <select name="category" class="form-select" aria-label="{{ __('owner_products.category') }}">
                        <option value="">{{ __('owner_products.all_categories') }}</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" @selected((string)($filters['category'] ?? '') === (string)$category->id)>{{ __($category->name) }}</option>
                        @endforeach
                    </select>
                    <select name="status" class="form-select" aria-label="{{ __('owner_products.status') }}">
                        <option value="">{{ __('owner_products.all_statuses') }}</option>
                        @foreach(['active','inactive','blocked'] as $status)
                            <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ __('owner_products.'.$status) }}</option>
                        @endforeach
                    </select>
                    <select name="stock" class="form-select" aria-label="{{ __('owner_products.stock') }}">
                        <option value="">{{ __('owner_products.all_stock') }}</option>
                        @foreach(['available','low','out'] as $stock)
                            <option value="{{ $stock }}" @selected(($filters['stock'] ?? '') === $stock)>{{ __('owner_products.'.$stock) }}</option>
                        @endforeach
                    </select>
                    <select name="sort" class="form-select owner-catalog-sort" aria-label="{{ __('owner_products.sort') }}">
                        @foreach(['newest','price_asc','price_desc','best_selling'] as $sort)
                            <option value="{{ $sort }}" @selected(($filters['sort'] ?? 'newest') === $sort)>{{ __('owner_products.'.$sort) }}</option>
                        @endforeach
                    </select>
                    @if($hasFilters || ($filters['sort'] ?? 'newest') !== 'newest')
                        <a href="{{ route('vendor.products.index', ['view' => $view, 'per_page' => $listOptions['per_page']]) }}" data-preserve-view class="owner-catalog-clear">{{ __('owner_products.reset') }}</a>
                    @endif
                </div>
                <input type="hidden" name="view" id="product-view" value="{{ $view }}">
            </form>

            @if($products->isEmpty())
                <div class="owner-product-empty">
                    <span class="owner-catalog-empty-icon"><i class="bi bi-{{ $counts['total'] ? 'search' : 'box-seam' }}" aria-hidden="true"></i></span>
                    <h2>{{ __('owner_products.'.($counts['total'] ? 'no_results' : 'empty_title')) }}</h2>
                    @if($counts['total'])
                        <a class="btn btn-outline-primary" data-preserve-view href="{{ route('vendor.products.index', ['view' => $view]) }}">{{ __('owner_products.reset') }}</a>
                    @else
                        <a class="btn btn-primary" href="{{ route('vendor.products.create') }}">{{ __('owner_products.add') }}</a>
                    @endif
                </div>
            @else
                <div class="owner-product-grid" data-product-panel="grid" @if($view !== 'grid') hidden @endif>
                    @foreach($products as $product)
                        <article class="owner-product-card">
                            <a class="owner-product-photo" href="{{ route('vendor.products.edit', $product) }}" aria-label="{{ __('owner_products.edit') }}: {{ $product->name }}">
                                <x-product-image :product="$product" alt="" class="w-100 h-100 object-fit-cover" />
                                @include('pages.vendor.products._status')
                            </a>
                            <div class="owner-product-info">
                                <p class="owner-muted">{{ __($product->category?->name ?? '—') }}</p>
                                <h2><a href="{{ route('vendor.products.edit', $product) }}">{{ $product->name }}</a></h2>
                                <strong class="owner-product-price"><x-money :amount="$product->price" /></strong>
                                <div class="owner-catalog-card-stock">
                                    @include('pages.vendor.products._stock')
                                    <span class="owner-muted">{{ __('owner_products.sold') }}: {{ $product->sold_count }}</span>
                                </div>
                                @include('pages.vendor.products._actions')
                            </div>
                        </article>
                    @endforeach
                </div>
                <div data-product-panel="table" @if($view !== 'table') hidden @endif>
                    <div class="table-responsive">
                        <table class="table align-middle owner-products-table">
                            <caption class="visually-hidden">{{ __('owner.products') }}</caption>
                            <thead><tr>@foreach(['product','price','stock','sold','status','actions'] as $column)<th scope="col">{{ __('owner_products.'.$column) }}</th>@endforeach</tr></thead>
                            <tbody>
                                @foreach($products as $product)
                                    <tr>
                                        <td>
                                            <a class="owner-product-table-name" href="{{ route('vendor.products.edit', $product) }}">
                                                <span class="owner-catalog-thumbnail"><x-product-image :product="$product" alt="" class="w-100 h-100 object-fit-cover" /></span>
                                                <span><strong>{{ $product->name }}</strong><small>{{ __($product->category?->name ?? '—') }}</small></span>
                                            </a>
                                        </td>
                                        <td class="owner-catalog-table-price"><x-money :amount="$product->price" /></td>
                                        <td>@include('pages.vendor.products._stock')</td>
                                        <td class="owner-catalog-number">{{ $product->sold_count }}</td>
                                        <td>@include('pages.vendor.products._status')</td>
                                        <td>@include('pages.vendor.products._actions')</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
            <footer class="owner-product-pagination">
                <label class="owner-catalog-page-size">
                    <span>{{ __('owner_products.per_page') }}</span>
                    <select name="per_page" class="form-select" form="product-filters">
                        @foreach([8,12,24] as $size)
                            <option value="{{ $size }}" @selected((int)($filters['per_page'] ?? 8) === $size)>{{ $size }}</option>
                        @endforeach
                    </select>
                </label>
                @if($products->isNotEmpty())
                    <span>{{ __('owner_products.results', ['from' => $products->firstItem(), 'to' => $products->lastItem(), 'total' => $products->total()]) }}</span>
                    {{ $products->links() }}
                @endif
            </footer>
        </section>
    </div>
    <script src="{{ asset('js/owner-products.js') }}" defer></script>
</x-layouts.owner>
