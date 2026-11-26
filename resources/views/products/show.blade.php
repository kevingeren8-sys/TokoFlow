@extends('layouts.app')

@section('title', $product->name)

@section('content')
<x-page-header :title="$product->name" :subtitle="$product->category->name">
    <a href="{{ route('products.index') }}" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left"></i> Kembali
    </a>
    @if (auth()->user()->isAdmin())
        <a href="{{ route('products.edit', $product) }}" class="btn btn-primary">
            <i class="bi bi-pencil"></i> Edit
        </a>
    @endif
</x-page-header>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <h2 class="h6 fw-bold mb-3">Informasi Produk</h2>
                <dl class="row mb-0">
                    <dt class="col-5 fw-normal text-secondary">Kode / Barcode</dt>
                    <dd class="col-7"><code>{{ $product->code }}</code></dd>

                    <dt class="col-5 fw-normal text-secondary">Kategori</dt>
                    <dd class="col-7">{{ $product->category->name }}</dd>

                    <dt class="col-5 fw-normal text-secondary">Satuan</dt>
                    <dd class="col-7">{{ $product->unit }}</dd>

                    <dt class="col-5 fw-normal text-secondary">Stok</dt>
                    <dd class="col-7">
                        {{ $product->stock }} {{ $product->unit }}
                        @if ($product->isLowStock())
                            <span class="badge text-bg-danger ms-1"><i class="bi bi-exclamation-triangle"></i> Stok menipis</span>
                        @endif
                    </dd>

                    <dt class="col-5 fw-normal text-secondary">Stok minimum</dt>
                    <dd class="col-7">{{ $product->min_stock }} {{ $product->unit }}</dd>

                    <dt class="col-5 fw-normal text-secondary">Status</dt>
                    <dd class="col-7 mb-0">
                        @if ($product->is_active)
                            <span class="badge text-bg-success">Aktif</span>
                        @else
                            <span class="badge text-bg-light border">Nonaktif</span>
                        @endif
                    </dd>
                </dl>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <h2 class="h6 fw-bold mb-3">Harga</h2>

                <div class="d-flex justify-content-between mb-2">
                    <span class="text-secondary">Harga jual</span>
                    <x-rupiah :value="$product->selling_price" class="fs-4 fw-bold" />
                </div>
                @if (auth()->user()->isAdmin())
                    @if ($cost === null)
                        <div class="d-flex justify-content-between mb-3">
                            <span class="text-secondary">Harga modal</span>
                            <span class="text-secondary fst-italic">Belum ada barang masuk</span>
                        </div>
                    @else
                        @php $margin = $product->selling_price - $cost; @endphp
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-secondary">{{ $isLastCost ? 'Modal terakhir (stok habis)' : 'Harga modal (FIFO)' }}</span>
                            <x-rupiah :value="$cost" class="fw-semibold" />
                        </div>
                        <div class="d-flex justify-content-between mb-3">
                            <span class="text-secondary">Margin</span>
                            <span @class(['fw-semibold', 'text-success' => $margin > 0, 'text-danger' => $margin < 0])>
                                {{ $margin < 0 ? '-' : '' }}<x-rupiah :value="abs($margin)" />
                                @if ($product->selling_price > 0)
                                    <small class="text-secondary fw-normal">({{ number_format($margin / $product->selling_price * 100, 1, ',', '.') }}% dari harga jual)</small>
                                @endif
                            </span>
                        </div>

                        @if ($margin < 0)
                            <div class="alert alert-danger py-2">
                                <i class="bi bi-exclamation-triangle"></i>
                                Harga jual <strong>lebih rendah dari modal</strong>. Toko rugi
                                <x-rupiah :value="abs($margin)" /> setiap {{ $product->unit }} terjual.
                            </div>
                        @endif
                    @endif
                @endif

                @if (auth()->user()->isAdmin())
                    <form method="POST" action="{{ route('products.price.update', $product) }}">
                        @csrf
                        @method('PUT')

                        <label for="selling_price" class="form-label">Ubah harga jual</label>
                        <div class="input-group has-validation">
                            <span class="input-group-text">Rp</span>
                            <input type="number" id="selling_price" name="selling_price" min="0" step="1"
                                   value="{{ old('selling_price', $product->selling_price) }}"
                                   @class(['form-control', 'is-invalid' => $errors->has('selling_price')]) required>
                            <button type="submit" class="btn btn-primary">Simpan harga</button>
                            @error('selling_price')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="form-text">Setiap perubahan dicatat di riwayat harga di bawah.</div>
                    </form>
                @endif
            </div>
        </div>
    </div>

    @if (auth()->user()->isAdmin())
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h2 class="h6 fw-bold mb-1">Batch Stok (FIFO)</h2>
                    <p class="text-secondary small mb-3">Barang yang paling lama masuk akan terjual lebih dulu.</p>

                    <div class="table-responsive">
                        <table class="table table-sm align-middle text-nowrap mb-0">
                            <thead>
                                <tr>
                                    <th>Tanggal masuk</th>
                                    <th>Dari</th>
                                    <th class="text-end">Modal / unit</th>
                                    <th class="text-end">Masuk</th>
                                    <th class="text-end">Sisa</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($batches as $batch)
                                    <tr>
                                        <td>{{ $batch->received_at->format('d/m/Y') }}</td>
                                        <td>
                                            @if ($batch->purchaseItem)
                                                <a href="{{ route('purchases.show', $batch->purchaseItem->purchase_id) }}" class="text-decoration-none">Barang masuk</a>
                                            @elseif ($batch->stockAdjustment)
                                                <a href="{{ route('stock-adjustments.show', $batch->stockAdjustment) }}" class="text-decoration-none">Stok opname</a>
                                            @endif
                                        </td>
                                        <td class="text-end"><x-rupiah :value="$batch->unit_cost" /></td>
                                        <td class="text-end">{{ $batch->initial_quantity }}</td>
                                        <td class="text-end fw-semibold">{{ $batch->remaining }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center text-secondary py-3">Tidak ada stok.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    @endif

    @if (auth()->user()->isAdmin())
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h2 class="h6 fw-bold mb-0">Perubahan Stok Terakhir</h2>
                        <a href="{{ route('stock-movements.index', ['search' => $product->code]) }}" class="small">Lihat semua</a>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-sm align-middle text-nowrap mb-0">
                            <thead>
                                <tr>
                                    <th>Waktu</th>
                                    <th>Jenis</th>
                                    <th class="text-end">Perubahan</th>
                                    <th class="text-end">Stok akhir</th>
                                    <th>Sumber</th>
                                    <th>Oleh</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($recentMovements as $movement)
                                    <tr>
                                        <td>{{ $movement->created_at->format('d/m/Y H:i') }}</td>
                                        <td>{{ $movement->type->label() }}</td>
                                        <td class="text-end">@include('stock-movements.quantity')</td>
                                        <td class="text-end">{{ $movement->stock_after }}</td>
                                        <td>@include('stock-movements.source')</td>
                                        <td>{{ $movement->user->name }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center text-secondary py-3">Stok belum pernah berubah.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <div class="col-12">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <h2 class="h6 fw-bold mb-3">Riwayat Harga Jual</h2>

                <div class="table-responsive">
                    <table class="table table-sm align-middle text-nowrap mb-0">
                        <thead>
                            <tr>
                                <th>Waktu</th>
                                <th class="text-end">Harga lama</th>
                                <th class="text-end">Harga baru</th>
                                <th class="text-end">Selisih</th>
                                <th>Diubah oleh</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($product->priceHistories as $history)
                                @php $difference = $history->new_price - $history->old_price; @endphp
                                <tr>
                                    <td>{{ $history->created_at->format('d/m/Y H:i') }}</td>
                                    <td class="text-end"><x-rupiah :value="$history->old_price" /></td>
                                    <td class="text-end"><x-rupiah :value="$history->new_price" /></td>
                                    <td @class(['text-end', 'text-success' => $difference > 0, 'text-danger' => $difference < 0])>
                                        {{ $difference > 0 ? '+' : '-' }}<x-rupiah :value="abs($difference)" />
                                    </td>
                                    <td>{{ $history->user->name }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center text-secondary py-3">Harga jual belum pernah diubah.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
