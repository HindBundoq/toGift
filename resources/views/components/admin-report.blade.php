@props(['title', 'subtitle' => '', 'labels', 'datasets', 'filename', 'labelHeading', 'ranking' => false, 'note' => ''])
<article class="admin-panel admin-report" data-admin-report data-filename="{{ $filename }}">
    <header class="admin-report-heading">
        <div><h3>{{ $title }}</h3><p class="admin-section-note">{{ $subtitle }}</p></div>
        <div class="admin-report-controls" data-report-controls hidden>
            @php($defaultView = $ranking ? 'rank' : (count($datasets) > 1 ? 'stacked' : 'bar'))
            <select class="form-select form-select-sm admin-report-view" data-report-view aria-label="{{ __('admin_dashboard.report.view') }} — {{ $title }}">
                <option value="chart">{{ __('admin_dashboard.report.'.$defaultView) }}</option>
                <option value="table">{{ __('admin_dashboard.report.table') }}</option>
            </select>
        </div>
    </header>
    <div class="admin-report-body">
        <div data-report-graphic>
            @if(count($labels) === 0 || collect($datasets)->sum(fn ($ds) => array_sum($ds['data'])) === 0)
                <div class="admin-empty"><i class="bi bi-bar-chart" aria-hidden="true"></i>{{ __('admin_dashboard.no_gifts') }}</div>
            @elseif($ranking)
                @php($total = max(1, array_sum($datasets[0]['data'])))
                <ul class="admin-category-list list-unstyled mb-0" aria-label="{{ $title }}">
                    @foreach($labels as $i => $name)
                        <li class="admin-category-row">
                            <span class="admin-category-name">{{ $name }}</span><strong>{{ number_format($datasets[0]['data'][$i]) }}</strong>
                            <div class="admin-ranking-track" aria-hidden="true"><span style="width:{{ $datasets[0]['data'][$i] / $total * 100 }}%"></span></div>
                        </li>
                    @endforeach
                </ul>
            @else
                <x-admin-column-chart :title="$title" :labels="$labels" :datasets="$datasets" />
            @endif
        </div>
        <details class="admin-report-data" data-report-data>
            <summary>{{ __('admin_dashboard.report.table') }}</summary>
            <div class="admin-report-table" tabindex="0" aria-label="{{ $title }}">
                <table class="table table-sm mb-0">
                    <thead><tr><th scope="col">{{ $labelHeading }}</th>@foreach($datasets as $ds)<th scope="col">{{ $ds['label'] }}</th>@endforeach</tr></thead>
                    <tbody>
                        @foreach($labels as $i => $label)
                            <tr><th scope="row">{{ $label }}</th>@foreach($datasets as $ds)<td>{{ $ds['data'][$i] ?? 0 }}</td>@endforeach</tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </details>
    </div>
    <footer class="admin-report-footer">
        @if($note)<p class="admin-section-note mb-0">{{ $note }}</p>@endif
        <div data-report-pagination class="admin-report-pagination" hidden>
            <button type="button" data-report-prev aria-label="{{ __('admin_dashboard.report.prev') }}"><i class="bi bi-chevron-left admin-arrow" aria-hidden="true"></i></button>
            <span data-report-page aria-live="polite" dir="ltr"></span>
            <button type="button" data-report-next aria-label="{{ __('admin_dashboard.report.next') }}"><i class="bi bi-chevron-right admin-arrow" aria-hidden="true"></i></button>
        </div>
    </footer>
</article>
