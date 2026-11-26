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
            {{-- Status dan stok menipis dipilih lewat chip di bawah, tapi tetap ikut saat mencari --}}
            <input type="hidden" name="status" value="{{ $filters['status'] }}">
            @if ($filters['low_stock'])
                <input type="hidden" name="low_stock" value="1">
            @endif

            <div class="col-12 col-md-6 col-xl-5">
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-upc-scan"></i></span>
                    <input type="search" name="search" value="{{ $filters['search'] }}" class="form-control"
                           placeholder="Cari nama atau scan barcode..." autofocus>
                </div>
            </div>
            <div class="col-8 col-md-4 col-xl-4">
                <select name="category_id" class="form-select" aria-label="Kategori">
                    <option value="">Semua kategori</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected($filters['category_id'] == $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-4 col-md-2 col-xl-3 d-grid">
                <button type="submit" class="btn btn-outline-secondary">Cari</button>
            </div>

            {{-- Chip filter --}}
            <div class="col-12 d-flex flex-wrap gap-2">
                @foreach (['aktif' => 'Aktif', 'nonaktif' => 'Nonaktif', 'semua' => 'Semua'] as $value => $label)
                    <a href="{{ request()->fullUrlWithQuery(['status' => $value, 'page' => null]) }}"
                       @class(['btn btn-sm tf-chip', 'active' => $filters['status'] === $value])>{{ $label }}</a>
                @endforeach
                <a href="{{ request()->fullUrlWithQuery(['low_stock' => $filters['low_stock'] ? null : 1, 'page' => null]) }}"
                   @class(['btn btn-sm tf-chip', 'active' => $filters['low_stock']])>
                    <i class="bi bi-exclamation-triangle"></i> Stok menipis
                </a>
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
