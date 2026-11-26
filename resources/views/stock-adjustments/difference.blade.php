{{-- Selisih stok opname: + bertambah, - berkurang --}}
<span @class(['fw-semibold', 'text-success' => $adjustment->difference > 0, 'text-danger' => $adjustment->difference < 0])>
    {{ $adjustment->difference > 0 ? '+' : '' }}{{ $adjustment->difference }}
</span>
