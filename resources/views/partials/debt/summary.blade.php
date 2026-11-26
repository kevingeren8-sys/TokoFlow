{{-- Kartu ringkasan di atas daftar utang/piutang. $summary dari controller, $label: "utang" atau "piutang" --}}
<div class="row g-3 mb-3">
    <div class="col-sm-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-secondary small">Total sisa {{ $label }} ({{ $summary['unpaid_count'] }} tagihan)</div>
                <x-rupiah :value="$summary['remaining']" class="fs-4 fw-bold" />
            </div>
        </div>
    </div>
    <div class="col-sm-6">
        <div @class(['card shadow-sm h-100', 'border-0' => $summary['overdue_count'] === 0, 'border-danger' => $summary['overdue_count'] > 0])>
            <div class="card-body">
                <div class="text-secondary small">Lewat jatuh tempo ({{ $summary['overdue_count'] }} tagihan)</div>
                <span @class(['fs-4 fw-bold', 'text-danger' => $summary['overdue_count'] > 0])>
                    <x-rupiah :value="$summary['overdue_remaining']" />
                </span>
            </div>
        </div>
    </div>
</div>
