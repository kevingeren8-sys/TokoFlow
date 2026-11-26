{{-- Badge status penjualan dan jenis pembayaran --}}
@if ($sale->isVoided())
    <span class="badge text-bg-danger">Dibatalkan</span>
@else
    <span class="badge text-bg-success">Selesai</span>
@endif
<span @class(['badge', 'text-bg-light border' => $sale->payment_type === \App\Enums\SalePaymentType::Tunai, 'text-bg-warning' => $sale->payment_type === \App\Enums\SalePaymentType::Kredit])>
    {{ $sale->payment_type->label() }}
</span>
