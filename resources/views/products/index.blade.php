@extends('layouts.app')

@section('title', 'Produk')

@section('content')
<x-page-header title="Produk" subtitle="Daftar barang, harga jual, dan stok">
    @if (auth()->user()->isAdmin())
        <a href="{{ route('products.create') }}" class="btn btn-primary">
            <i class="bi bi-plus-lg"></i> Tambah Produk
        </a>
    @endif
</x-page-header>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <form method="GET" action="{{ route('products.index') }}" class="row g-2 mb-3">
            <div class="col-12 col-md-6 col-xl-4">
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-upc-scan"></i></span>
                    <input type="search" name="search" value="{{ $filters['search'] }}" class="form-control"
                           placeholder="Cari nama atau scan barcode..." autofocus>
                </div>
            </div>
            <div class="col-6 col-md-3 col-xl-3">
                <select name="category_id" class="form-select" aria-label="Kategori">
                    <option value="">Semua kategori</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected($filters['category_id'] == $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-3 col-xl-2">
                <select name="status" class="form-select" aria-label="Status">
                    <option value="aktif" @selected($filters['status'] === 'aktif')>Aktif</option>
                    <option value="nonaktif" @selected($filters['status'] === 'nonaktif')>Nonaktif</option>
                    <option value="semua" @selected($filters['status'] === 'semua')>Semua status</option>
                </select>
            </div>
            <div class="col-12 col-xl-3 d-flex align-items-center gap-3">
                <div class="form-check mb-0">
                    <input class="form-check-input" type="checkbox" name="low_stock" value="1" id="low_stock" @checked($filters['low_stock'])>
                    <label class="form-check-label text-nowrap" for="low_stock">Stok menipis</label>
                </div>
                <button type="submit" class="btn btn-outline-secondary ms-auto">Terapkan</button>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-hover align-middle text-nowrap mb-0">
                <thead>
                    <tr>
                        <th>Kode / Barcode</th>
                        <th>Nama</th>
                        <th>Kategori</th>
                        <th class="text-end">Harga Jual</th>
                        <th class="text-end">Stok</th>
                        <th>Status</th>
                        @if (auth()->user()->isAdmin())
                            <th class="text-end">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse ($products as $product)
                        <tr>
                            <td><code>{{ $product->code }}</code></td>
                            <td>
                                <a href="{{ route('products.show', $product) }}" class="text-decoration-none fw-semibold">{{ $product->name }}</a>
                            </td>
                            <td>{{ $product->category->name }}</td>
                            <td class="text-end"><x-rupiah :value="$product->selling_price" /></td>
                            <td class="text-end">
                                @if ($product->isLowStock())
                                    <span class="badge text-bg-danger" title="Stok minimum {{ $product->min_stock }}">
                                        <i class="bi bi-exclamation-triangle"></i> {{ $product->stock }} {{ $product->unit }}
                                    </span>
                                @else
                                    {{ $product->stock }} {{ $product->unit }}
                                @endif
                            </td>
                            <td>
                                @if ($product->is_active)
                                    <span class="badge text-bg-success">Aktif</span>
                                @else
                                    <span class="badge text-bg-light border">Nonaktif</span>
                                @endif
                            </td>
                            @if (auth()->user()->isAdmin())
                                <td class="text-end">
                                    <a href="{{ route('products.edit', $product) }}" class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-pencil"></i> Edit
                                    </a>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-secondary py-4">Belum ada produk yang cocok.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-3">
            {{ $products->links() }}
        </div>
    </div>
</div>
@endsection
