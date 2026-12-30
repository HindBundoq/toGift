<x-layouts.dashboard :title="__('admin_dashboard.nav.overview')" area="admin">
    @php
        $kpis = collect($stats['kpis'])->keyBy('label');
        $tasks = [
            ['label' => 'pending', 'count' => $pendingStoreCount, 'icon' => 'shop-window', 'tone' => 'amber', 'url' => route('admin.stores.index', ['status' => 'pending'])],
            ['label' => 'ready', 'count' => $readyOrders, 'icon' => 'box-seam', 'tone' => 'cherry', 'url' => route('admin.orders.index', ['status' => 'ready'])],
            ['label' => 'shipping', 'count' => $outForDelivery, 'icon' => 'truck', 'tone' => 'blue', 'url' => route('admin.orders.index', ['status' => 'out_for_delivery'])],
            ['label' => 'flagged', 'count' => $flaggedReviews, 'icon' => 'flag', 'tone' => 'neutral', 'url' => route('admin.reviews.index', ['status' => 'flagged'])],
        ];
        $snapshot = [
            ['key' => 'Registered users', 'label' => 'users', 'icon' => 'people', 'url' => route('admin.users.index')],
            ['key' => 'Approved stores', 'label' => 'stores', 'icon' => 'shop', 'url' => route('admin.stores.index', ['status' => 'approved'])],
            ['key' => 'Gifts delivered', 'label' => 'delivered', 'icon' => 'check2-circle', 'url' => route('admin.orders.index', ['status' => 'delivered'])],
            ['key' => 'Active group gifts', 'label' => 'groups', 'icon' => 'people-fill', 'url' => route('admin.group-gifts.index')],
        ];
        $individual = array_sum($stats['series']['individual']['values']);
        $group = array_sum($stats['series']['group']['values']);
        $giftTotal = $individual + $group;
    @endphp

    <div class="admin-overview">
        <section class="admin-section" aria-labelledby="admin-tasks-title">
            <div class="admin-section-head">
                <h2 id="admin-tasks-title">{{ __('admin_dashboard.attention') }}</h2>
            </div>
            <div class="admin-task-grid">
                @foreach($tasks as $task)
                    <a class="admin-task admin-task--{{ $task['count'] ? $task['tone'] : 'neutral' }}" href="{{ $task['url'] }}">
                        <span class="admin-task-icon"><i class="bi bi-{{ $task['icon'] }}" aria-hidden="true"></i></span>
                        <span class="admin-task-text">
                            <strong data-admin-count="{{ $task['label'] }}">{{ number_format($task['count']) }}</strong>
                            <span>{{ __('admin_dashboard.tasks.'.$task['label']) }}</span>
                        </span>
                        <i class="bi bi-chevron-right admin-arrow" aria-hidden="true"></i>
                    </a>
                @endforeach
            </div>
        </section>

        <section class="admin-section" aria-labelledby="admin-snapshot-title">
            <div class="admin-section-head">
                <h2 id="admin-snapshot-title">{{ __('admin_dashboard.snapshot') }}</h2>
                <span class="admin-section-note">{{ __('admin_dashboard.current_totals') }}</span>
            </div>
            <div class="admin-metric-grid">
                @foreach($snapshot as $metric)
                    <a class="admin-metric admin-metric-link" href="{{ $metric['url'] }}">
                        <div class="admin-metric-heading">
                            <span>{{ __('admin_dashboard.metrics.'.$metric['label']) }}</span>
                            <span class="admin-metric-icon"><i class="bi bi-{{ $metric['icon'] }}" aria-hidden="true"></i></span>
                        </div>
                        <strong class="admin-metric-value">{{ number_format((int) $kpis[$metric['key']]['value']) }}</strong>
                    </a>
                @endforeach
            </div>
        </section>

        <section class="admin-section" aria-labelledby="admin-performance-title">
            <div class="admin-section-head admin-period-heading">
                <h2 id="admin-performance-title">{{ __('admin_dashboard.performance') }}</h2>
                <div class="admin-performance-actions">
                <form method="GET" action="{{ route('admin.dashboard') }}" class="admin-range">
                    <label for="admin-range" class="visually-hidden">{{ __('admin_dashboard.date_range') }}</label>
                    <select id="admin-range" name="range" class="form-select form-select-sm" onchange="this.form.submit()">
                        @foreach(\App\Services\StatsService::RANGES as $key => $label)
                            <option value="{{ $key }}" @selected($range['key'] === $key)>{{ __('admin_dashboard.ranges.'.$key) }}</option>
                        @endforeach
                    </select>
                    <noscript><button class="btn btn-sm btn-outline-secondary">{{ __('admin_dashboard.apply') }}</button></noscript>
                </form>
                <button type="button" class="btn btn-sm admin-export-all" data-admin-export hidden>
                    <i class="bi bi-file-earmark-spreadsheet" aria-hidden="true"></i> {{ __('admin_dashboard.report.export') }}
                </button>
                </div>
            </div>
            <p class="admin-section-note text-danger mb-0" data-admin-export-error role="alert" hidden>{{ __('admin_dashboard.report.export_error') }}</p>
            @include('pages.admin._report-workbook')
            <div class="admin-performance-grid">
                <article class="admin-metric admin-metric-featured">
                    <div class="admin-metric-heading"><span>{{ __('admin_dashboard.metrics.volume') }}</span><i class="bi bi-cash-stack" aria-hidden="true"></i></div>
                    <strong class="admin-metric-value" dir="ltr">{{ number_format((float) $kpis['Gift volume']['value'], 3) }} <small>JOD</small></strong>
                    @if($kpis['Gift volume']['change'] !== null)
                        <div class="admin-comparison"><i class="bi bi-arrow-{{ $kpis['Gift volume']['change'] >= 0 ? 'up':'down' }}-right" aria-hidden="true"></i> {{ $kpis['Gift volume']['change'] > 0 ? '+' : '' }}{{ $kpis['Gift volume']['change'] }}% {{ __('admin_dashboard.previous') }}</div>
                    @endif
                </article>
                <article class="admin-metric">
                    <div class="admin-metric-heading"><span>{{ __('admin_dashboard.metrics.revenue') }}</span><span class="admin-metric-icon"><i class="bi bi-credit-card" aria-hidden="true"></i></span></div>
                    <strong class="admin-metric-value" dir="ltr">{{ number_format((float) $kpis['Subscription revenue']['value'], 3) }} <small>JOD</small></strong>
                </article>
                <article class="admin-metric">
                    <div class="admin-metric-heading"><span>{{ __('admin_dashboard.metrics.gifts') }}</span><span class="admin-metric-icon"><i class="bi bi-gift" aria-hidden="true"></i></span></div>
                    <strong class="admin-metric-value">{{ number_format($giftTotal) }}</strong>
                    <span class="admin-metric-note">{{ number_format($individual) }} {{ __('admin_dashboard.individual') }} · {{ number_format($group) }} {{ __('admin_dashboard.group') }}</span>
                </article>
            </div>
            <div class="admin-chart-grid">
                <x-admin-report :title="__('admin_dashboard.activity')" :subtitle="__('admin_dashboard.activity_interval.'.$range['key'])"
                    :labels="$stats['activity']['labels']" :datasets="[
                        ['label' => __('admin_dashboard.individual'), 'data' => $stats['activityIndividual']['values'], 'color' => '#861D3C'],
                        ['label' => __('admin_dashboard.group'), 'data' => $stats['activityGroup']['values'], 'color' => '#497B70'],
                    ]" :filename="'paid-gifts-'.$range['key']" :label-heading="__('admin_dashboard.report.period')"
                    :note="__('admin_dashboard.report.partial_period')" />
                <x-admin-report :title="__('admin_dashboard.categories')" :subtitle="__('admin_dashboard.ranges.'.$range['key'])"
                    :labels="$stats['categories']->pluck('name')->map(fn ($name) => __($name))->all()"
                    :datasets="[['label' => __('admin_dashboard.metrics.gifts'), 'data' => $stats['categories']->pluck('count')->all()]]"
                    :filename="'active-categories-'.$range['key']" :label-heading="__('admin_dashboard.report.category')" :ranking="true"
                    :note="__('admin_dashboard.category_scope', ['active' => number_format($stats['categories']->sum('count')), 'excluded' => number_format($stats['categoryExcludedCount'])])" />
            </div>
            <div class="admin-chart-grid">
                <x-admin-report :title="__('admin_dashboard.seasonal')" :subtitle="__('admin_dashboard.seasonal_period')"
                    :labels="$stats['seasonal']['labels']" :datasets="[['label' => __('admin_dashboard.metrics.gifts'), 'data' => $stats['seasonal']['values'], 'color' => '#861D3C']]"
                    filename="seasonal-patterns-last-2-years" :label-heading="__('admin_dashboard.report.month')" />
                <article class="admin-panel">
                    <div class="admin-section-head"><h3>{{ __('admin_dashboard.top_products') }}</h3><a class="admin-panel-link" href="{{ route('admin.products.index') }}">{{ __('admin_dashboard.nav.products') }} <i class="bi bi-chevron-right admin-arrow" aria-hidden="true"></i></a></div>
                    <p class="admin-section-note">{{ __('admin_dashboard.ranges.'.$range['key']) }}</p>
                    @php($max = max(1, $stats['topProducts']->max('count') ?? 1))
                    @forelse($stats['topProducts'] as $p)
                        <div class="admin-ranking">
                            <div class="admin-ranking-product">
                                @if($p['listed'])
                                    <a href="{{ route('products.show', $p['slug']) }}" title="{{ $p['name'] }}">{{ $p['name'] }} <i class="bi bi-arrow-up-right" aria-hidden="true"></i></a>
                                @else
                                    <span>{{ $p['name'] }}</span>
                                    <small>{{ __('admin_dashboard.report.not_listed') }}</small>
                                @endif
                            </div><strong>{{ $p['count'] }}</strong>
                            <div class="admin-ranking-track" aria-hidden="true"><span style="width:{{ $p['count'] / $max * 100 }}%"></span></div>
                        </div>
                    @empty
                        <div class="admin-empty"><i class="bi bi-gift" aria-hidden="true"></i>{{ __('admin_dashboard.no_gifts') }}</div>
                    @endforelse
                </article>
            </div>
        </section>

        <section class="admin-panel admin-application-panel" aria-labelledby="admin-applications-title">
            <div class="admin-section-head">
                <h2 id="admin-applications-title">{{ __('admin_dashboard.recent_applications') }}</h2>
                <a href="{{ route('admin.stores.index', ['status' => 'pending']) }}" class="admin-panel-link">{{ __('admin_dashboard.view_all') }} <i class="bi bi-chevron-right admin-arrow" aria-hidden="true"></i></a>
            </div>
            @forelse($pendingStores as $store)
                <a class="admin-application" href="{{ route('admin.stores.show', $store) }}">
                    <span class="admin-metric-icon"><i class="bi bi-shop" aria-hidden="true"></i></span>
                    <span class="admin-application-text"><strong>{{ $store->name }}</strong><small>{{ $store->owner?->full_name }}</small></span>
                    <time datetime="{{ $store->created_at?->toIso8601String() }}">{{ $store->created_at?->translatedFormat('d M Y') }}</time>
                    <i class="bi bi-chevron-right admin-arrow" aria-hidden="true"></i>
                </a>
            @empty
                <div class="admin-empty admin-empty--compact"><i class="bi bi-check-circle" aria-hidden="true"></i>{{ __('admin_dashboard.no_applications') }}</div>
            @endforelse
        </section>
    </div>
</x-layouts.dashboard>
