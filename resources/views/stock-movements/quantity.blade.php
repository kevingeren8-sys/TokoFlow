{{-- Perubahan stok: hijau kalau bertambah, merah kalau berkurang --}}
<span @class(['fw-semibold', 'text-success' => $movement->quantity > 0, 'text-danger' => $movement->quantity < 0])>
    {{ $movement->quantity > 0 ? '+' : '' }}{{ $movement->quantity }}
</span>
