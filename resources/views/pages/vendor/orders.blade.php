<x-layouts.owner :store="$store" :title="__('owner.orders')">
    @php
        $stages = ['paid', 'preparing', 'ready', 'out_for_delivery', 'delivered'];
        $tabs = ['' => __('owner_operations.all_orders'), 'paid' => __('owner_operations.new_orders')];
        foreach (array_slice($stages, 1) as $stage) {
            $tabs[$stage] = __('owner.'.$stage);
        }
        if ($counts->has('refunded') || $status === 'refunded') {
            $tabs['refunded'] = __('owner_operations.refunded');
        }
        $total = $counts->sum();
    @endphp
    <div class="owner-operations owner-orders-page">
        <header class="owner-operations-heading owner-enter">
            <h1>{{ __('owner.orders') }}</h1>
        </header>

        <section class="owner-operations-panel owner-enter" aria-label="{{ __('owner.orders') }}">
            <nav class="order-filter-tabs" aria-label="{{ __('owner_operations.filter_status') }}">
                @foreach($tabs as $key => $label)
                    <a href="{{ route('vendor.orders.index', array_filter(['status' => $key, 'q' => $search], fn ($value) => $value !== '')) }}"
                       class="order-filter-tab" @if($status === $key) aria-current="page" @endif>
                        <span>{{ $label }}</span><span class="order-filter-count">{{ $key === '' ? $total : ($counts[$key] ?? 0) }}</span>
                    </a>
                @endforeach
            </nav>

            <form class="order-search-form" method="GET" action="{{ route('vendor.orders.index') }}">
                @if($status !== '')<input type="hidden" name="status" value="{{ $status }}">@endif
                <div class="order-search-field">
                    <i class="bi bi-search" aria-hidden="true"></i>
                    <label for="order-search" class="visually-hidden">{{ __('owner_operations.search_orders') }}</label>
                    <input id="order-search" name="q" type="search" class="form-control" placeholder="{{ __('owner_operations.search_orders') }}" value="{{ $search }}" maxlength="120">
                </div>
                <button class="btn btn-outline-primary" type="submit">{{ __('owner_operations.search') }}</button>
                @if($search !== '')
                    <a class="order-clear-search" href="{{ route('vendor.orders.index', $status ? ['status' => $status] : []) }}">{{ __('owner_operations.clear_search') }}</a>
                @endif
            </form>

            @if($orders->isEmpty())
                <div class="owner-operations-empty">
                    <span class="owner-operations-empty-icon"><i class="bi bi-{{ $total ? 'search' : 'bag-check' }}" aria-hidden="true"></i></span>
                    <h2>{{ __($total || $search !== '' || $status !== '' ? 'owner_operations.no_matching_orders' : 'owner_operations.no_orders') }}</h2>
                    @if($total || $search !== '' || $status !== '')
                        <a class="btn btn-outline-primary" href="{{ route('vendor.orders.index') }}">{{ __('owner_operations.all_orders') }}</a>
                    @else
                        <p>{{ __('owner_operations.first_order_hint') }}</p>
                        <a class="btn btn-outline-primary" href="{{ route('vendor.products.index') }}">{{ __('owner.products') }}</a>
                    @endif
                </div>
            @else
                <div class="order-list">
                    @foreach($orders as $order)
                        @php
                            $stepIndex = array_search($order->status, $stages, true);
                            $next = ['paid' => 'preparing', 'preparing' => 'ready'][$order->status] ?? null;
                            $statusLabel = $tabs[$order->status] ?? ucfirst(str_replace('_', ' ', $order->status));
                        @endphp
                        <article class="order-item" aria-labelledby="order-{{ $order->id }}-title">
                            <div class="order-item-top">
                                <h2 id="order-{{ $order->id }}-title"><bdi>{{ $order->number() }}</bdi></h2>
                                @if($order->paid_at)
                                    <time datetime="{{ $order->paid_at->toIso8601String() }}">{{ $order->paid_at->copy()->locale(app()->getLocale())->translatedFormat('j M Y, H:i') }}</time>
                                @endif
                                <span class="order-state order-state--{{ $order->status }}"><span aria-hidden="true"></span>{{ $statusLabel }}</span>
                            </div>
                            <div class="order-item-body">
                                <div class="order-item-product">
                                    <span class="order-photo"><x-product-image :product="$order->product" alt="" class="w-100 h-100 object-fit-cover" /></span>
                                    <div>
                                        <h3>{{ $order->product->name }}</h3>
                                        <p>{{ __('owner_operations.for_recipient', ['name' => $order->recipient?->first_name ?? '—']) }}</p>
                                        <strong><x-money :amount="$order->product_price" /></strong>
                                    </div>
                                </div>
                                <div class="order-item-action">
                                    @if($next)
                                        <form method="POST" action="{{ route('vendor.orders.update', $order) }}">
                                            @csrf @method('PATCH')
                                            <input type="hidden" name="status" value="{{ $next }}">
                                            <button type="submit" class="btn btn-primary"><i class="bi bi-{{ $next === 'preparing' ? 'box-seam' : 'check2-circle' }}" aria-hidden="true"></i>
                                                {{ __('owner_operations.'.($next === 'preparing' ? 'start_preparing' : 'mark_ready')) }}
                                            </button>
                                        </form>
                                    @elseif($order->status === 'ready')
                                        <span class="order-next-hint"><i class="bi bi-truck" aria-hidden="true"></i> {{ __('owner_operations.waiting_pickup') }}</span>
                                    @endif
                                </div>
                            </div>

                            <details class="order-details" @if($order->gift_message && $order->status === 'preparing') open @endif>
                                <summary>
                                    <i class="bi bi-card-text" aria-hidden="true"></i>
                                    {{ __('owner_operations.order_details') }}
                                    @if($order->gift_message)<span class="order-message-indicator">{{ __('owner_operations.has_message') }}</span>@endif
                                    <i class="bi bi-chevron-down order-details-chevron" aria-hidden="true"></i>
                                </summary>
                                <div class="order-details-content">
                                    <div>
                                        <h4>{{ __('owner_operations.gift_message') }}</h4>
                                        <p class="order-gift-message">{{ $order->gift_message ?: __('owner_operations.no_message') }}</p>
                                    </div>
                                    @if($stepIndex !== false)
                                        <ol class="order-progress" aria-label="{{ __('owner_operations.order_progress') }}">
                                            @foreach($stages as $index => $stage)
                                                <li class="{{ $index < $stepIndex ? 'is-done' : ($index === $stepIndex ? 'is-current' : '') }}" @if($index === $stepIndex) aria-current="step" @endif>
                                                    <span class="order-progress-dot"><i class="bi bi-{{ $index < $stepIndex ? 'check-lg' : ['credit-card','box-seam','bag-check','truck','check2-circle'][$index] }}" aria-hidden="true"></i></span>
                                                    <span>{{ __('owner_operations.stage_'.$stage) }}</span>
                                                </li>
                                            @endforeach
                                        </ol>
                                    @endif
                                </div>
                            </details>
                        </article>
                    @endforeach
                </div>
                <footer class="owner-operations-pagination">
                    <span>{{ __('owner_operations.order_results', ['from' => $orders->firstItem(), 'to' => $orders->lastItem(), 'total' => $orders->total()]) }}</span>
                    {{ $orders->links() }}
                </footer>
            @endif
        </section>
    </div>
</x-layouts.owner>
