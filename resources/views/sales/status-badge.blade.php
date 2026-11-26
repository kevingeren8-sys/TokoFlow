{{-- Badge status penjualan --}}
@if ($sale->isVoided())
    <span class="badge text-bg-danger">Dibatalkan</span>
@else
    <span class="badge text-bg-success">Selesai</span>
@endif
