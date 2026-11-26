{{-- Baris ikon cepat (lingkaran pucat + label). $links: array of [label, route, icon] --}}
<div class="card border-0 shadow-sm mb-3">
    <div class="card-body py-3">
        <div class="d-flex justify-content-around text-center">
            @foreach ($links as [$label, $route, $icon])
                <a href="{{ route($route) }}" class="tf-quick-link d-flex flex-column align-items-center gap-1">
                    <span class="tf-icon-tile"><i class="bi bi-{{ $icon }}"></i></span>
                    {{ $label }}
                </a>
            @endforeach
        </div>
    </div>
</div>
