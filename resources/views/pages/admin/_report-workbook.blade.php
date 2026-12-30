{{-- The export uses the same authorized dashboard figures and contains no user-level records. --}}
@php
    $period = __('admin_dashboard.ranges.'.$range['key']).' · '.$range['from']->toDateString().' – '.now()->toDateString();
    $current = __('admin_dashboard.current_totals');
    $report = fn ($key) => __('admin_dashboard.report.'.$key);
    $paidLabel = __('admin_dashboard.metrics.gifts');
    $summaryRows = [
        [__('admin_dashboard.metrics.volume'), (float) $kpis['Gift volume']['value'], $period],
        [__('admin_dashboard.metrics.revenue'), (float) $kpis['Subscription revenue']['value'], $period],
        [$paidLabel, $giftTotal, $period],
        [__('admin_dashboard.individual'), $individual, $period],
        [__('admin_dashboard.group'), $group, $period],
    ];
    foreach ($snapshot as $metric) {
        $summaryRows[] = [__('admin_dashboard.metrics.'.$metric['label']), (int) $kpis[$metric['key']]['value'], $current];
    }
    foreach ($tasks as $task) {
        $summaryRows[] = [__('admin_dashboard.tasks.'.$task['label']), $task['count'], $current];
    }

    $paidRows = [];
    foreach ($stats['series']['individual']['labels'] as $i => $label) {
        $single = $stats['series']['individual']['values'][$i];
        $grouped = $stats['series']['group']['values'][$i];
        $paidRows[] = [$label, $single, $grouped, $single + $grouped];
    }
    $seasonalRows = [];
    foreach ($stats['seasonal']['labels'] as $i => $label) {
        $seasonalRows[] = [$label, $stats['seasonal']['values'][$i]];
    }

    $workbook = [
        'filename' => 'togift-analytics-'.$range['key'].'-'.now()->toDateString(),
        'rtl' => app()->getLocale() === 'ar',
        'sheets' => [
            [
                'name' => $report('sheet_summary'),
                'title' => __('admin_dashboard.snapshot'),
                'scope' => $period,
                'headers' => [$report('metric'), $report('value'), $report('period')],
                'rows' => $summaryRows,
                'moneyRows' => [0, 1],
            ],
            [
                'name' => $report('sheet_paid'),
                'title' => __('admin_dashboard.activity'),
                'scope' => $period.' · '.__('admin_dashboard.activity_interval.'.($range['monthly'] ? '12m' : '7d')),
                'headers' => [$report('period'), __('admin_dashboard.individual'), __('admin_dashboard.group'), $paidLabel],
                'rows' => $paidRows,
            ],
            [
                'name' => $report('sheet_categories'),
                'title' => __('admin_dashboard.categories'),
                'scope' => $period.' · '.__('admin_dashboard.category_scope', ['active' => $stats['categories']->sum('count'), 'excluded' => $stats['categoryExcludedCount']]),
                'headers' => [$report('category'), $paidLabel],
                'rows' => $stats['categories']->map(fn ($category) => [__($category['name']), $category['count']])->all(),
            ],
            [
                'name' => $report('sheet_seasonal'),
                'title' => __('admin_dashboard.seasonal'),
                'scope' => __('admin_dashboard.seasonal_period'),
                'headers' => [$report('month'), $paidLabel],
                'rows' => $seasonalRows,
            ],
            [
                'name' => $report('sheet_products'),
                'title' => __('admin_dashboard.top_products'),
                'scope' => $period.' · '.$report('top_five'),
                'headers' => [$report('product'), $paidLabel, $report('product_link')],
                'rows' => $stats['topProducts']->map(fn ($product) => [
                    $product['name'], $product['count'], $product['listed'] ? route('products.show', $product['slug']) : $report('not_listed'),
                ])->all(),
            ],
        ],
    ];
@endphp
<script type="application/json" data-admin-workbook>@json($workbook)</script>
