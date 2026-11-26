{{-- Kartu stok menipis di dashboard (admin dan kasir). $lowStockProducts: maksimal 5 produk --}}
<div class="card border-0 shadow-sm h-100">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h2 class="h6 fw-bold mb-0"><i class="bi bi-box-seam"></i> Stok menipis</h2>
            <a href="{{ route('products.index', ['low_stock' => 1]) }}" class="small">Lihat semua</a>
        </div>
        <div class="list-group list-group-flush">
            @forelse ($lowStockProducts as $product)
                <a href="{{ route('products.show', $product) }}" class="list-group-item list-group-item-action px-0 d-flex justify-content-between gap-2">
                    <span>{{ $product->name }}</span>
                    <span class="text-nowrap">
                        <span class="text-danger fw-semibold">{{ $product->stock }}</span>
                        <span class="text-secondary">/ min {{ $product->min_stock }} {{ $product->unit }}</span>
                    </span>
                </a>
            @empty
                <p class="text-secondary mb-0">Semua stok aman.</p>
            @endforelse
        </div>
    </div>
</div>
