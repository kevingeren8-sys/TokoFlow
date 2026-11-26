{{-- Grafik omzet harian dari $daily (hasil ReportService::dailyTotals) --}}
@php
    $dayNames = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    $bars = [];
    foreach ($daily as $day) {
        $bars[] = [
            'label' => $day['date']->format('d/m'),
            'value' => $day['omzet'],
            'tooltip' => $dayNames[$day['date']->dayOfWeek].' '.$day['date']->format('d/m/Y')
                .': omzet Rp '.number_format($day['omzet'], 0, ',', '.')
                .' ('.$day['sales_count'].' penjualan)',
        ];
    }
@endphp

<x-bar-chart :bars="$bars" :label="$chartLabel" />
