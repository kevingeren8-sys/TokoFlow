{{-- Badge pembayaran barang masuk: Lunas, atau Tempo dengan status utangnya --}}
@if ($purchase->payment_type === \App\Enums\PaymentType::Lunas)
    <span class="badge text-bg-success">Lunas</span>
@elseif ($purchase->payable?->status === \App\Enums\DebtStatus::Lunas)
    <span class="badge text-bg-success">Tempo · lunas</span>
@elseif ($purchase->payable?->isOverdue())
    <span class="badge text-bg-danger">Tempo · lewat jatuh tempo</span>
@else
    <span class="badge text-bg-warning">Tempo · s.d. {{ $purchase->payable?->due_date->format('d/m/Y') }}</span>
@endif
