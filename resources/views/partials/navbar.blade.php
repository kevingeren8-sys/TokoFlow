<nav class="navbar tf-navbar bg-white sticky-top d-print-none" style="height: 56px">
    <div class="container-fluid">
        <div class="d-flex align-items-center gap-2">
            <button class="btn btn-outline-secondary btn-sm d-lg-none" type="button"
                    data-bs-toggle="offcanvas" data-bs-target="#sidebar" aria-controls="sidebar" aria-label="Buka menu">
                <i class="bi bi-list fs-5"></i>
            </button>

            <a class="navbar-brand fw-bold text-primary" href="{{ route('dashboard') }}">
                <i class="bi bi-shop"></i> TokoFlow
            </a>
        </div>

        <div class="d-flex align-items-center gap-2">
        {{-- Lonceng stok menipis ($lowStockCount diisi oleh View Composer di AppServiceProvider) --}}
        <div class="dropdown">
            <button class="btn btn-light btn-sm position-relative" type="button" data-bs-toggle="dropdown" aria-expanded="false"
                    aria-label="Stok menipis ({{ $lowStockCount }})">
                <i class="bi bi-bell"></i>
                @if ($lowStockCount > 0)
                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill text-bg-danger">{{ $lowStockCount }}</span>
                @endif
            </button>

            <ul class="dropdown-menu dropdown-menu-end shadow bell-menu">
                <li class="px-3 py-2 fw-semibold">Pengingat</li>
                @if ($lowStockCount > 0)
                    <li>
                        <a class="dropdown-item" href="{{ route('products.index', ['low_stock' => 1]) }}">
                            <i class="bi bi-box-seam text-danger"></i> {{ $lowStockCount }} produk stok menipis
                        </a>
                    </li>
                @else
                    <li class="px-3 pb-2 text-secondary small">Semua stok aman.</li>
                @endif
            </ul>
        </div>

        <div class="dropdown">
            <button class="btn btn-light btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                <i class="bi bi-person-circle"></i>
                <span class="d-none d-sm-inline">{{ auth()->user()->name }}</span>
            </button>

            <ul class="dropdown-menu dropdown-menu-end">
                <li class="px-3 py-2">
                    <div class="fw-semibold">{{ auth()->user()->name }}</div>
                    <span class="badge text-bg-secondary">{{ auth()->user()->role->label() }}</span>
                </li>
                <li><hr class="dropdown-divider"></li>
                <li>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="dropdown-item text-danger">
                            <i class="bi bi-box-arrow-right"></i> Keluar
                        </button>
                    </form>
                </li>
            </ul>
        </div>
        </div>
    </div>
</nav>
