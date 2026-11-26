{{--
    Kartu angka ringkasan: judul, angka besar, garis aksen, dan catatan.
    $title, $value (sudah diformat), $icon (Bootstrap Icons), $note (opsional), $link (opsional: tombol panah bulat)
--}}
<div class="card border-0 shadow-sm h-100">
    <div class="card-body d-flex flex-column">
        <div class="d-flex justify-content-between align-items-start gap-2">
            <div class="text-secondary small fw-semibold">{{ $title }}</div>
            <i class="bi bi-{{ $icon }} text-secondary"></i>
        </div>
        <div class="tf-stat-value text-nowrap mt-1">{{ $value }}</div>
        <div class="tf-accent-line my-2"></div>
        <div class="d-flex justify-content-between align-items-end gap-2 mt-auto">
            <div class="small text-secondary">{{ $note ?? '' }}</div>
            @if (! empty($link))
                <a href="{{ $link }}" class="tf-round-btn flex-shrink-0" aria-label="Lihat detail {{ $title }}">
                    <i class="bi bi-chevron-right"></i>
                </a>
            @endif
        </div>
    </div>
</div>
