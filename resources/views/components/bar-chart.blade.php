@props(['bars', 'label' => 'Grafik', 'height' => 200])

{{--
    Grafik batang sederhana dari HTML/CSS (tanpa library), jadi teksnya tetap tajam di HP dan laptop.
    $bars: array of ['label' => '26/11', 'value' => 125000, 'tooltip' => 'Kamis 26/11: Rp 125.000']
--}}
@php
    // Nilai atas sumbu Y dibulatkan ke angka "enak" (1, 2, 5 x 10^n).
    $maxValue = max(1, max(array_column($bars, 'value') ?: [0]));
    $magnitude = 10 ** floor(log10($maxValue));
    $niceMax = collect([1, 2, 5, 10])->map(fn ($step) => $step * $magnitude)->first(fn ($value) => $value >= $maxValue);

    $labelEvery = (int) ceil(max(1, count($bars)) / 8); // paling banyak sekitar 8 label tanggal

    $shortRupiah = function (int $value): string {
        if ($value >= 1000000) {
            return rtrim(rtrim(number_format($value / 1000000, 1, ',', '.'), '0'), ',').' jt';
        }
        if ($value >= 1000) {
            return number_format($value / 1000, 0, ',', '.').' rb';
        }

        return (string) $value;
    };
@endphp

<div class="bar-chart" role="img" aria-label="{{ $label }}">
    <div class="bar-chart-body" style="height: {{ $height }}px">
        {{-- Angka sumbu Y + garis bantu --}}
        @foreach ([1, 0.5, 0] as $fraction)
            <div class="bar-chart-gridline" style="bottom: {{ $fraction * 100 }}%">
                <span>{{ $shortRupiah((int) ($niceMax * $fraction)) }}</span>
            </div>
        @endforeach

        <div class="bar-chart-plot">
            @foreach ($bars as $bar)
                <div class="bar-chart-column" title="{{ $bar['tooltip'] }}">
                    @if ($bar['value'] > 0)
                        <div class="bar-chart-fill" style="height: {{ max(1, $bar['value'] / $niceMax * 100) }}%"></div>
                    @endif
                </div>
            @endforeach
        </div>
    </div>

    <div class="bar-chart-labels">
        @foreach ($bars as $index => $bar)
            <span>{{ $index % $labelEvery === 0 ? $bar['label'] : '' }}</span>
        @endforeach
    </div>
</div>
