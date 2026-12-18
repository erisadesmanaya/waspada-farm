@php
    $largestValue = max(0, ...array_map('intval', array_values($series)));
    $magnitude = 10 ** floor(log10(max(1, $largestValue)));
    $interval = (int) max(1, ceil($largestValue / (3 * $magnitude)) * $magnitude);
    if ($largestValue <= 3) {
        $interval = 1;
    } elseif ($largestValue < 2 * $magnitude) {
        $interval = (int) max(1, ceil($largestValue / 3 / ($magnitude / 10)) * ($magnitude / 10));
    }
    $axisMax = $interval * 3;
    $formatValue = static fn ($value) => ($currency ?? '').number_format($value, 0, ',', '.');
@endphp
<figure class="card bar-chart">
    <figcaption>{{ $chartTitle }}</figcaption>
    <ul>
        @foreach($series as $label => $value)
            <li>
                <div class="chart-row-label"><span>{{ $label }}</span><strong>{{ $formatValue($value) }}</strong></div>
                <div class="bar-track" aria-hidden="true"><div style="width: {{ max(0, (float) $value / $axisMax * 100) }}%"></div></div>
            </li>
        @endforeach
    </ul>
    <div class="chart-axis" aria-hidden="true">
        @for($tick = 0; $tick <= 3; $tick++)
            <span>{{ $formatValue($tick * $interval) }}</span>
        @endfor
    </div>
</figure>
