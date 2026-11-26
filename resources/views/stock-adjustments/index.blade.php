@extends('layouts.app')

@section('title', 'Stok Opname')

@section('content')
<x-page-header title="Stok Opname" subtitle="Menyamakan stok sistem dengan hasil hitung di rak">
    <a href="{{ route('stock-adjustments.create') }}" class="btn btn-primary">
        <i class="bi bi-plus-lg"></i> Catat Stok Opname
    </a>
</x-page-header>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <form method="GET" action="{{ route('stock-adjustments.index') }}" class="mb-3">
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-search"></i></span>
                <input type="search" name="search" value="{{ $search }}" class="form-control" placeholder="Cari nomor atau produk...">
                <button type="submit" class="btn btn-outline-secondary">Cari</button>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-hover align-middle text-nowrap mb-0">
                <thead>
                    <tr>
                        <th>Nomor</th>
                        <th>Waktu</th>
                        <th>Produk</th>
                        <th class="text-end">Stok sistem</th>
                        <th class="text-end">Hasil hitung</th>
                        <th class="text-end">Selisih</th>
                        <th class="text-end">Nilai modal</th>
                        <th>Oleh</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($adjustments as $adjustment)
                        <tr>
                            <td><a href="{{ route('stock-adjustments.show', $adjustment) }}" class="fw-semibold text-decoration-none">{{ $adjustment->number }}</a></td>
                            <td>{{ $adjustment->created_at->format('d/m/Y H:i') }}</td>
                            <td>{{ $adjustment->product->name }}</td>
                            <td class="text-end">{{ $adjustment->system_stock }}</td>
                            <td class="text-end">{{ $adjustment->counted_stock }}</td>
                            <td class="text-end">@include('stock-adjustments.difference')</td>
                            <td class="text-end"><x-rupiah :value="$adjustment->total_cost" /></td>
                            <td>{{ $adjustment->user->name }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-secondary py-4">Belum ada stok opname.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-3">
            {{ $adjustments->links() }}
        </div>
    </div>
</div>
@endsection
