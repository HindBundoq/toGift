@props(['title', 'labels', 'datasets'])
@php
    // Always use a zero baseline and four evenly spaced tick intervals.
    $totals = array_map(fn ($i) => array_sum(array_map(fn ($ds) => $ds['data'][$i] ?? 0, $datasets)), array_keys($labels));
    $step = max(1, (int) ceil(max($totals) / 4));
    $ceiling = $step * 4;
    $colors = ['#861d3c', '#497b70'];
@endphp
<div class="admin-columns" style="--columns:{{ count($labels) }};--column-min:{{ count($labels) > 8 ? 37 : 48 }}px">
    <div class="admin-column-scale" aria-hidden="true">
        @for($tick = 4; $tick >= 0; $tick--)
            <span style="top:{{ (4 - $tick) * 25 }}%">{{ number_format($tick * $step) }}</span>
        @endfor
    </div>
    <div class="admin-column-main">
        <div class="admin-column-plot" role="group" aria-label="{{ $title }}">
            <div class="admin-column-gridlines" aria-hidden="true">
                @for($tick = 0; $tick <= 4; $tick++)
                    <span style="bottom:{{ $tick * 25 }}%"></span>
                @endfor
            </div>
            @foreach($labels as $i => $label)
                @php
                    $total = $totals[$i];
                    $description = $label.' · '.implode(' · ', array_map(fn ($ds) => $ds['label'].': '.number_format($ds['data'][$i] ?? 0), $datasets));
                @endphp
                <div class="admin-column-slot" role="img" tabindex="0" aria-label="{{ $description }}" title="{{ $description }}">
                    <div class="admin-column-stack" style="height:{{ $total / $ceiling * 100 }}%">
                        <span class="admin-column-count" aria-hidden="true">{{ number_format($total) }}</span>
                        @foreach($datasets as $j => $ds)
                            @php($value = $ds['data'][$i] ?? 0)
                            @if($value > 0)
                                <span class="admin-column-segment" aria-hidden="true" style="height:{{ $value / max(1, $total) * 100 }}%;background:{{ $colors[$j % count($colors)] }}"></span>
                            @endif
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
        <div class="admin-column-labels" aria-hidden="true">
            @foreach($labels as $label)
                <span title="{{ $label }}">
                    @if(str_contains($label, ' – '))
                        @foreach(explode(' – ', $label, 2) as $part)
                            <span>{{ $loop->last ? '– ' : '' }}{{ $part }}</span>
                        @endforeach
                    @else
                        {{ $label }}
                    @endif
                </span>
            @endforeach
        </div>
    </div>
    @if(count($datasets) > 1)
        <div class="admin-column-legend">
            @foreach($datasets as $j => $ds)
                <span><i aria-hidden="true" style="background:{{ $colors[$j % count($colors)] }}"></i>{{ $ds['label'] }}</span>
            @endforeach
        </div>
    @endif
</div>
