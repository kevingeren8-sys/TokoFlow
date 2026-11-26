@extends('layouts.app')

@section('title', 'Catat Barang Keluar')

@section('content')
<x-page-header title="Catat Barang Keluar" subtitle="Stok diambil dari batch paling lama (FIFO). Tidak bisa diedit setelah disimpan." />

<div class="card border-0 shadow-sm" style="max-width: 44rem">
    <div class="card-body">
        <form method="POST" action="{{ route('stock-outs.store') }}" id="stock-out-form">
            @csrf

            @include('partials.product-picker', ['product' => $oldProduct])

            <div class="row">
                <div class="col-md-6">
                    <x-input name="quantity" type="number" label="Jumlah keluar" min="1" step="1" required />
                </div>
                <div class="col-md-6">
                    @php
                        $reasonOptions = ['' => '-- Pilih alasan --'];
                        foreach ($reasons as $reason) {
                            $reasonOptions[$reason->value] = $reason->label();
                        }
                    @endphp
                    <x-select name="reason" label="Alasan" :options="$reasonOptions" required />
                </div>
                <div class="col-md-6">
                    <x-input name="out_date" type="date" label="Tanggal" :value="today()->toDateString()"
                             :max="today()->toDateString()" required />
                </div>
                <div class="col-md-6">
                    <x-input name="note" label="Catatan (opsional)" placeholder="Misalnya: kemasan sobek" />
                </div>
            </div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> Simpan</button>
                <a href="{{ route('stock-outs.index') }}" class="btn btn-outline-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection
