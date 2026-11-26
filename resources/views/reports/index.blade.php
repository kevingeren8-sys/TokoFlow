@extends('layouts.app')

@section('title', 'Laporan')

@php
    $rupiah = fn (int $value) => 'Rp '.number_format($value, 0, ',', '.');
    $period = $from->format('d/m/Y').' – '.$to->format('d/m/Y');
@endphp

@section('content')
<x-page-header title="Laporan Penjualan" :subtitle="'Periode '.$period.'. Penjualan yang dibatalkan tidak dihitung.'">
    <button type="button" class="btn btn-outline-secondary d-print-none" onclick="window.print()"><i class="bi bi-printer"></i> Cetak</button>
</x-page-header>

{{-- Filter tanggal --}}
<div class="card border-0 shadow-sm mb-3 d-print-none">
    <div class="card-body">
        <form method="GET" action="{{ route('reports.index') }}" class="row g-2 align-items-end">
            <div class="col-6 col-md-3">
                <label for="from" class="form-label small mb-1">Dari</label>
                <input type="date" id="from" name="from" value="{{ $from->toDateString() }}" class="form-control @error('from') is-invalid @enderror">
            </div>
            <div class="col-6 col-md-3">
                <label for="to" class="form-label small mb-1">Sampai</label>
                <input type="date" id="to" name="to" value="{{ $to->toDateString() }}" class="form-control @error('to') is-invalid @enderror">
            </div>
            <div class="col-12 col-md-2 d-grid">
                <button type="submit" class="btn btn-primary">Tampilkan</button>
            </div>
            <div class="col-12 col-md-4 d-flex flex-wrap gap-1">
                @foreach ($presets as $name => [$presetFrom, $presetTo])
                    @php $isActive = $presetFrom->isSameDay($from) && $presetTo->isSameDay($to); @endphp
                    <a href="{{ route('reports.index', ['from' => $presetFrom->toDateString(), 'to' => $presetTo->toDateString()]) }}"
                       @class(['btn btn-sm', 'btn-secondary' => $isActive, 'btn-outline-secondary' => ! $isActive])>{{ $name }}</a>
                @endforeach
            </div>
            @if ($errors->any())
                <div class="col-12 text-danger small">{{ $errors->first() }}</div>
            @endif
        </form>
    </div>
</div>

{{-- Ringkasan --}}
<div class="row g-3 mb-3">
    <div class="col-6 col-xl">
        @include('partials.stat-card', ['title' => 'Jumlah penjualan', 'icon' => 'receipt', 'value' => number_format($summary['sales_count'], 0, ',', '.'), 'note' => 'transaksi'])
    </div>
    <div class="col-6 col-xl">
        @include('partials.stat-card', ['title' => 'Omzet', 'icon' => 'cash-stack', 'value' => $rupiah($summary['omzet']), 'note' => 'yang dibayar pelanggan'])
    </div>
    <div class="col-6 col-xl">
        @include('partials.stat-card', ['title' => 'HPP (modal FIFO)', 'icon' => 'box-seam', 'value' => $rupiah($summary['hpp']), 'note' => 'modal barang terjual'])
    </div>
    <div class="col-6 col-xl">
        @include('partials.stat-card', ['title' => 'Estimasi laba kotor', 'icon' => 'graph-up-arrow', 'value' => $rupiah($summary['profit']), 'note' => 'Margin '.number_format($summary['margin'], 1, ',', '.').'% · omzet − HPP'])
    </div>
    <div class="col-12 col-xl">
        @include('partials.stat-card', ['title' => 'Kerugian barang keluar', 'icon' => 'box-arrow-up', 'value' => $rupiah($summary['stock_out_loss']), 'note' => 'rusak, hilang, kedaluwarsa, dll.'])
    </div>
</div>

{{-- Grafik harian --}}
<div class="card border-0 shadow-sm mb-3">
    <div class="card-body">
        <h2 class="h6 fw-bold mb-3">Omzet harian</h2>
        @include('partials.daily-chart', ['chartLabel' => 'Grafik omzet harian periode '.$period])
    </div>
</div>

<div class="row g-3">
    {{-- Produk terlaris --}}
    <div class="col-xl-7">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <h2 class="h6 fw-bold mb-3">Produk terlaris</h2>
                <div class="table-responsive">
                    <table class="table table-sm align-middle text-nowrap mb-0">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Produk</th>
                                <th class="text-end">Terjual</th>
                                <th class="text-end">Omzet</th>
                                <th class="text-end">HPP</th>
                                <th class="text-end">Laba kotor</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($bestSellers as $row)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td>
                                        @if ($row['product'])
                                            <a href="{{ route('products.show', $row['product']) }}" class="text-decoration-none">{{ $row['name'] }}</a>
                                        @else
                                            {{ $row['name'] }}
                                        @endif
                                    </td>
                                    <td class="text-end">{{ $row['quantity'] }} {{ $row['unit'] }}</td>
                                    <td class="text-end"><x-rupiah :value="$row['omzet']" /></td>
                                    <td class="text-end text-secondary"><x-rupiah :value="$row['hpp']" /></td>
                                    <td class="text-end fw-semibold"><x-rupiah :value="$row['profit']" /></td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center text-secondary py-3">Belum ada penjualan di periode ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-5">
        {{-- Per jenis pembayaran --}}
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-body">
                <h2 class="h6 fw-bold mb-3">Per jenis pembayaran</h2>
                <table class="table table-sm align-middle mb-0">
                    <tbody>
                        @foreach ($paymentTypes as $row)
                            <tr>
                                <td>{{ $row['type']->label() }}</td>
                                <td class="text-end text-secondary">{{ $row['sales_count'] }} transaksi</td>
                                <td class="text-end"><x-rupiah :value="$row['omzet']" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Kerugian barang keluar --}}
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <h2 class="h6 fw-bold mb-3">Kerugian barang keluar per alasan</h2>
                <table class="table table-sm align-middle mb-0">
                    <tbody>
                        @foreach ($stockOutLosses as $row)
                            <tr>
                                <td>{{ $row['reason']->label() }}</td>
                                <td class="text-end text-secondary">{{ $row['quantity'] }} barang</td>
                                <td @class(['text-end', 'text-danger' => $row['loss'] > 0])><x-rupiah :value="$row['loss']" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Tabel harian --}}
    <div class="col-12">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <h2 class="h6 fw-bold mb-3">Rincian harian</h2>
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle text-nowrap mb-0">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th class="text-end">Penjualan</th>
                                <th class="text-end">Omzet</th>
                                <th class="text-end">HPP</th>
                                <th class="text-end">Laba kotor</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($daily as $day)
                                <tr @class(['text-secondary' => $day['sales_count'] === 0])>
                                    <td>{{ $day['date']->format('d/m/Y') }}</td>
                                    <td class="text-end">{{ $day['sales_count'] }}</td>
                                    <td class="text-end"><x-rupiah :value="$day['omzet']" /></td>
                                    <td class="text-end"><x-rupiah :value="$day['hpp']" /></td>
                                    <td class="text-end"><x-rupiah :value="$day['profit']" /></td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr class="fw-bold">
                                <td>Total</td>
                                <td class="text-end">{{ $summary['sales_count'] }}</td>
                                <td class="text-end"><x-rupiah :value="$summary['omzet']" /></td>
                                <td class="text-end"><x-rupiah :value="$summary['hpp']" /></td>
                                <td class="text-end"><x-rupiah :value="$summary['profit']" /></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
