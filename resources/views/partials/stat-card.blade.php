{{-- Kartu angka ringkasan. $title, $value (sudah diformat), $note (opsional), $icon (Bootstrap Icons) --}}
<div class="card border-0 shadow-sm h-100">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-start gap-2">
            <div class="text-secondary small">{{ $title }}</div>
            <i class="bi bi-{{ $icon }} text-secondary"></i>
        </div>
        <div class="fs-4 fw-bold text-nowrap">{{ $value }}</div>
        @if (! empty($note))
            <div class="small text-secondary">{{ $note }}</div>
        @endif
    </div>
</div>
