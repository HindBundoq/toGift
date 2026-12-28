<x-layouts.owner :store="$store">
    <div class="owner-dashboard-content owner-dashboard-content--studio">
        <section class="owner-welcome owner-enter">
            <div class="owner-store-identity">
                <span class="owner-store-logo">
                    @if($store->logo_path)
                        <img src="{{ \App\Support\ImageStore::url($store->logo_path) }}" alt="">
                    @else
                        <i class="bi bi-shop" aria-hidden="true"></i>
                    @endif
                </span>
                <div>
                    <h1>{{ $store->name }}</h1>
                    @if($stats)
                        <div class="owner-store-meta">
                            <span><i class="bi bi-box-seam" aria-hidden="true"></i> {{ $stats['kpis'][3]['value'] }} {{ __('owner.active') }}</span>
                            @if($store->canSell())
                                <a href="{{ route('stores.show', $store) }}">{{ __('owner.public_preview') }} <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i></a>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
            @if($stats)
                <div class="owner-actions">
                    <form method="GET" action="{{ route('vendor.dashboard') }}">
                        <select class="form-select" name="range" aria-label="{{ __('owner.period') }}" onchange="this.form.submit()">
                            @foreach(\App\Services\StatsService::RANGES as $key => $label)
                                <option value="{{ $key }}" @selected($range['key'] === $key)>{{ __('owner.'.$key) }}</option>
                            @endforeach
                        </select>
                        <noscript><button class="btn btn-outline-primary" type="submit">{{ __('owner.apply') }}</button></noscript>
                    </form>
                    <a class="btn btn-primary" href="{{ route('vendor.products.create') }}"><i class="bi bi-plus-lg" aria-hidden="true"></i> {{ __('owner.add') }}</a>
                </div>
            @endif
        </section>

        @if(!$stats)
            <section class="owner-card owner-enter">
                <h2>{{ __('owner.'.$store->status) }}</h2>
                @if($store->rejection_reason)<p>{{ $store->rejection_reason }}</p>@endif
                <a class="btn btn-outline-primary" href="{{ route('vendor.store.edit') }}">{{ __('owner.store') }}</a>
            </section>
        @else
            @php
                $subscriptionDue = !$store->hasActiveSubscription() || $store->subscription_ends_at?->lte(now()->addDays(14));
                $waiting = $stats['kpis'][2]['value'];
                $hasSales = array_sum($stats['countSeries']['values']) > 0;
                $hasOrders = $stats['statuses']->sum() > 0;
            @endphp
            <section class="owner-kpis owner-enter" aria-label="{{ __('owner.overview') }}">
                @foreach(array_slice($stats['kpis'], 0, 3) as $index => $kpi)
                    <article class="owner-card owner-kpi {{ $index === 0 ? 'owner-kpi--income' : '' }}">
                        <div class="owner-kpi-caption"><i class="bi bi-{{ ['cash-coin','gift','clipboard-check'][$index] }} owner-icon" aria-hidden="true"></i><h2>{{ __('owner.'.['sales','sold','prepare'][$index]) }}</h2></div>
                        <strong class="owner-value"><bdi data-count="{{ $kpi['value'] }}" data-decimals="{{ $index === 0 ? 3 : 0 }}">{{ number_format((float)$kpi['value'], $index === 0 ? 3 : 0) }}</bdi>@if($index === 0) <small>{{ __('owner.currency') }}</small>@endif</strong>
                        <p class="owner-muted">{{ $index < 2 ? __('owner.'.$range['key']) : __('owner.current') }}</p>
                        @if($index < 2 && $kpi['change'] !== null)<small class="{{ $kpi['change'] >= 0 ? 'text-success' : 'text-danger' }}">{{ $kpi['change'] }}% · {{ __('owner.compare') }}</small>@endif
                    </article>
                @endforeach
                <article class="owner-card owner-kpi">
                    <div class="owner-kpi-caption"><i class="bi bi-people owner-icon" aria-hidden="true"></i><h2>{{ __('owner.followers') }}</h2></div>
                    <strong class="owner-value" data-count="{{ $followers }}">{{ number_format($followers) }}</strong>
                    <p class="owner-muted">{{ __('owner.current') }}</p>
                </article>
            </section>

            @if(!$productCount)
                <section class="owner-card owner-next-step owner-enter">
                    <i class="bi bi-gift" aria-hidden="true"></i>
                    <div><h2>{{ __('owner.first_product') }}</h2><p>{{ __('owner.first_product_help') }}</p></div>
                    <a class="btn btn-primary" href="{{ route('vendor.products.create') }}">{{ __('owner.add') }}</a>
                </section>
            @endif

            <div class="owner-studio-grid owner-enter">
                <article class="owner-card owner-sales-panel">
                    <div class="owner-card-heading">
                        <div><h2>{{ __('owner.chart') }}</h2><p class="owner-muted">{{ __('owner.'.$range['key']) }}</p></div>
                        <span class="owner-chart-icon"><i class="bi bi-bar-chart" aria-hidden="true"></i></span>
                    </div>
                    <x-chart type="line" :label="__('owner.chart')" :unit="__('owner.currency')" :decimals="3" :labels="$stats['series']['labels']" :datasets="[['label' => __('owner.sales'), 'data' => $stats['series']['values'], 'color' => '#861d3c', 'borderDash' => $hasSales ? [] : [5, 4], 'clip' => 5]]" />
                    @unless($hasSales)
                        <p class="owner-chart-note"><i class="bi bi-info-circle" aria-hidden="true"></i> {{ __('owner.no_sales') }}</p>
                    @endunless
                </article>
                <article class="owner-card owner-quick-panel">
                    <div class="owner-card-heading"><h2>{{ __('owner.quick_actions') }}</h2><span class="owner-chart-icon"><i class="bi bi-lightning-charge" aria-hidden="true"></i></span></div>
                    <div class="owner-quick-list">
                        @foreach([
                            ['box-seam', 'owner.products', route('vendor.products.index')],
                            ['clipboard-check', 'owner.orders', route('vendor.orders.index')],
                            ['shop', 'owner.store', route('vendor.store.edit')],
                        ] as [$icon, $label, $url])
                            <a href="{{ $url }}" class="owner-quick-action"><span class="owner-quick-icon"><i class="bi bi-{{ $icon }}" aria-hidden="true"></i></span><strong>{{ __($label) }}</strong><i class="bi bi-chevron-{{ app()->isLocale('ar') ? 'left' : 'right' }}" aria-hidden="true"></i></a>
                        @endforeach
                    </div>
                    @if($waiting || $stockCounts['low'] || $stockCounts['out'] || $subscriptionDue)
                        <div class="owner-studio-alerts" aria-label="{{ __('owner.alerts') }}">
                            <h3>{{ __('owner.alerts') }}</h3>
                            @if($waiting)
                                <a class="owner-task owner-task--urgent" href="{{ route('vendor.orders.index', ['status' => 'paid']) }}"><i class="bi bi-clock-history" aria-hidden="true"></i><span>{{ __('owner.prepare') }}</span><strong>{{ $waiting }}</strong></a>
                            @endif
                            @if($stockCounts['low'])
                                <a class="owner-task" href="{{ route('vendor.products.index', ['status' => 'active', 'stock' => 'low']) }}"><i class="bi bi-exclamation-triangle" aria-hidden="true"></i><span>{{ __('owner.stock_low') }}</span><strong>{{ $stockCounts['low'] }}</strong></a>
                            @endif
                            @if($stockCounts['out'])
                                <a class="owner-task owner-task--urgent" href="{{ route('vendor.products.index', ['status' => 'active', 'stock' => 'out']) }}"><i class="bi bi-box-seam" aria-hidden="true"></i><span>{{ __('owner.stock_out') }}</span><strong>{{ $stockCounts['out'] }}</strong></a>
                            @endif
                            @if($subscriptionDue)
                                <a class="owner-task" href="{{ route('vendor.subscription') }}"><i class="bi bi-credit-card" aria-hidden="true"></i><span>{{ $store->hasActiveSubscription() ? __('owner.subscription_due') : __('owner.sub_inactive') }}</span></a>
                            @endif
                        </div>
                    @endif
                </article>

                <article class="owner-card owner-recent {{ array_sum($stockCounts) ? '' : 'owner-recent--wide' }}">
                    <div class="owner-card-heading"><h2>{{ __('owner.recent') }}</h2><a href="{{ route('vendor.orders.index') }}">{{ __('owner.orders') }} <i class="bi bi-arrow-{{ app()->isLocale('ar') ? 'left' : 'right' }}" aria-hidden="true"></i></a></div>
                    @if($recentOrders->isNotEmpty())
                        <div class="table-responsive"><table class="table table-sm align-middle"><thead><tr>@foreach(['number','product','date','amount','status'] as $column)<th scope="col">{{ __('owner.'.$column) }}</th>@endforeach</tr></thead><tbody>
                            @foreach($recentOrders as $order)<tr><td>{{ $order->number() }}</td><td>{{ __($order->product->name) }}</td><td>{{ $order->paid_at->format('Y-m-d') }}</td><td><x-money :amount="$order->product_price" /></td><td><x-status-badge :status="$order->status" /></td></tr>@endforeach
                        </tbody></table></div>
                    @else
                        <div class="owner-orders-empty">
                            <span class="owner-empty-icon"><i class="bi bi-inbox" aria-hidden="true"></i></span>
                            <strong>{{ __('owner.no_orders') }}</strong>
                            <span>{{ __('owner.no_orders_help') }}</span>
                        </div>
                    @endif
                    @if($hasOrders)
                        <div class="owner-order-statuses">
                            @foreach($stats['statuses']->filter() as $status => $count)
                                <span><strong>{{ $count }}</strong> {{ __('owner.'.$status) }}</span>
                            @endforeach
                        </div>
                    @endif
                </article>
                @if(array_sum($stockCounts))
                    <article class="owner-card owner-inventory-panel">
                        <div class="owner-card-heading"><h2>{{ __('owner.stock_overview') }}</h2><a href="{{ route('vendor.products.index', ['status' => 'active']) }}">{{ __('owner.products') }}</a></div>
                        <div class="owner-inventory-total"><strong>{{ array_sum($stockCounts) }}</strong> <span>{{ __('owner.active') }}</span></div>
                        <div class="owner-stock-breakdown">
                            <x-chart type="doughnut" size="sm" :legend="false" :table="false" :label="__('owner.stock_overview')" :labels="[__('owner.stock_healthy'), __('owner.stock_low'), __('owner.stock_out')]" :datasets="[['label' => __('owner.products'), 'data' => array_values($stockCounts), 'backgroundColor' => ['#43876b','#e2a650','#a83454']]]" />
                            <ul class="owner-stock-legend">
                                @foreach([
                                    ['healthy', 'owner.stock_healthy'],
                                    ['low', 'owner.stock_low'],
                                    ['out', 'owner.stock_out'],
                                ] as [$key, $label])
                                    <li><span class="owner-stock-dot owner-stock-dot--{{ $key }}" aria-hidden="true"></span><span>{{ __($label) }}</span><strong>{{ $stockCounts[$key] }}</strong></li>
                                @endforeach
                            </ul>
                        </div>
                    </article>
                @endif
                @if($hasOrders)
                    <article class="owner-card owner-analytics">
                        <div class="owner-card-heading"><h2>{{ __('owner.status') }}</h2><span class="owner-muted">{{ __('owner.all') }}</span></div>
                        <x-chart type="doughnut" size="sm" :label="__('owner.status')" :labels="$stats['statuses']->keys()->map(fn ($status) => __('owner.'.$status))->all()" :datasets="[['label' => __('owner.orders'), 'data' => $stats['statuses']->values()->all(), 'backgroundColor' => ['#e2a650','#c76c91','#a83454','#7660a5','#43876b']]]" />
                    </article>
                @endif
                @if($hasSales && $stats['topProducts']->isNotEmpty())
                    <article class="owner-card owner-analytics">
                        <div class="owner-card-heading"><h2>{{ __('owner.best') }}</h2><span class="owner-muted">{{ __('owner.'.$range['key']) }}</span></div>
                        <x-chart type="bar" axis="y" size="sm" :label="__('owner.best')" :labels="$stats['topProducts']->pluck('name')->all()" :datasets="[['label' => __('owner.sold'), 'data' => $stats['topProducts']->pluck('count')->all()]]" />
                    </article>
                @endif
            </div>

            <div class="owner-subscription-bar">
                <div><i class="bi bi-credit-card" aria-hidden="true"></i> <strong>{{ __('owner.'.($store->hasActiveSubscription() ? 'sub_active' : 'sub_inactive')) }}</strong>
                    @if($store->subscription_ends_at)<span class="owner-muted">{{ __('owner.until') }}: {{ $store->subscription_ends_at->format('Y-m-d') }}</span>@endif
                </div>
                <a href="{{ route('vendor.subscription') }}">{{ __('owner.manage') }}</a>
            </div>
        @endif
    </div>
</x-layouts.owner>
