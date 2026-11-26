{{-- Status utang/piutang. $debt: Payable atau Receivable --}}
@switch($debt->status)
    @case(\App\Enums\DebtStatus::Lunas)
        <span class="badge text-bg-success">Lunas</span>
        @break
    @case(\App\Enums\DebtStatus::Dibatalkan)
        <span class="badge text-bg-light border">Dibatalkan</span>
        @break
    @default
        <span class="badge text-bg-secondary">Belum lunas</span>
@endswitch
