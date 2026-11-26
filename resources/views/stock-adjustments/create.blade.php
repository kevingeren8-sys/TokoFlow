@extends('layouts.app')

@section('title', 'Catat Stok Opname')

@section('content')
<x-page-header title="Catat Stok Opname" subtitle="Hitung barang di rak, lalu isi jumlahnya. Selisih dihitung otomatis." />

<div class="card border-0 shadow-sm" style="max-width: 44rem">
    <div class="card-body">
        <form method="POST" action="{{ route('stock-adjustments.store') }}" id="stock-adjustment-form">
            @csrf

            @include('partials.product-picker', ['product' => $oldProduct])

            <x-input name="counted_stock" type="number" label="Hasil hitung fisik" min="0" step="1" required />

            <div id="difference-info" class="alert d-none" role="status"></div>

            <div id="unit-cost-group" @class(['d-none' => ! $errors->has('unit_cost')])>
                <x-input name="unit_cost" type="number" label="Modal per unit (Rp)" min="0" step="1"
                         help="Produk ini belum pernah ada barang masuk, jadi modal untuk stok yang bertambah perlu diisi." />
            </div>

            <x-input name="note" label="Catatan (opsional)" placeholder="Misalnya: opname akhir bulan" />

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> Simpan</button>
                <a href="{{ route('stock-adjustments.index') }}" class="btn btn-outline-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection
