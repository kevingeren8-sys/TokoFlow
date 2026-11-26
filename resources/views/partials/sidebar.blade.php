<aside class="sidebar offcanvas-lg offcanvas-start bg-white border-end d-print-none" tabindex="-1" id="sidebar" aria-labelledby="sidebarLabel">
    <div class="offcanvas-header border-bottom">
        <h5 class="offcanvas-title fw-bold text-primary" id="sidebarLabel">
            <i class="bi bi-shop"></i> TokoFlow
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" data-bs-target="#sidebar" aria-label="Tutup"></button>
    </div>

    <div class="offcanvas-body p-3">
        <ul class="nav flex-column gap-1 w-100">
            <li class="nav-item">
                <a href="{{ route('dashboard') }}" @class(['nav-link', 'active' => request()->routeIs('dashboard')])>
                    <i class="bi bi-speedometer2 me-2"></i> Dashboard
                </a>
            </li>

            <li class="nav-item mt-3">
                <small class="text-secondary text-uppercase px-3">Penjualan</small>
            </li>
            <li class="nav-item">
                <a href="{{ route('pos.index') }}" @class(['nav-link', 'active' => request()->routeIs('pos.*')])>
                    <i class="bi bi-cart3 me-2"></i> Kasir
                </a>
            </li>
            <li class="nav-item">
                <a href="{{ route('sales.index') }}" @class(['nav-link', 'active' => request()->routeIs('sales.*')])>
                    <i class="bi bi-receipt me-2"></i> Riwayat Penjualan
                </a>
            </li>
            @if (auth()->user()->isAdmin())
                <li class="nav-item">
                    <a href="{{ route('customers.index') }}" @class(['nav-link', 'active' => request()->routeIs('customers.*')])>
                        <i class="bi bi-person-vcard me-2"></i> Pelanggan
                    </a>
                </li>
            @endif

            <li class="nav-item mt-3">
                <small class="text-secondary text-uppercase px-3">Inventaris</small>
            </li>
            <li class="nav-item">
                <a href="{{ route('products.index') }}" @class(['nav-link', 'active' => request()->routeIs('products.*')])>
                    <i class="bi bi-box-seam me-2"></i> Produk
                </a>
            </li>
            @if (auth()->user()->isAdmin())
                <li class="nav-item">
                    <a href="{{ route('categories.index') }}" @class(['nav-link', 'active' => request()->routeIs('categories.*')])>
                        <i class="bi bi-tags me-2"></i> Kategori
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('stock-outs.index') }}" @class(['nav-link', 'active' => request()->routeIs('stock-outs.*')])>
                        <i class="bi bi-box-arrow-up me-2"></i> Barang Keluar
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('stock-adjustments.index') }}" @class(['nav-link', 'active' => request()->routeIs('stock-adjustments.*')])>
                        <i class="bi bi-clipboard-check me-2"></i> Stok Opname
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('stock-movements.index') }}" @class(['nav-link', 'active' => request()->routeIs('stock-movements.*')])>
                        <i class="bi bi-clock-history me-2"></i> Riwayat Stok
                    </a>
                </li>
            @endif

            @if (auth()->user()->isAdmin())
                <li class="nav-item mt-3">
                    <small class="text-secondary text-uppercase px-3">Pembelian</small>
                </li>
                <li class="nav-item">
                    <a href="{{ route('purchases.index') }}" @class(['nav-link', 'active' => request()->routeIs('purchases.*')])>
                        <i class="bi bi-box-arrow-in-down me-2"></i> Barang Masuk
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('suppliers.index') }}" @class(['nav-link', 'active' => request()->routeIs('suppliers.*')])>
                        <i class="bi bi-truck me-2"></i> Supplier
                    </a>
                </li>

                <li class="nav-item mt-3">
                    <small class="text-secondary text-uppercase px-3">Keuangan</small>
                </li>
                <li class="nav-item">
                    <a href="{{ route('payables.index') }}" @class(['nav-link', 'active' => request()->routeIs('payables.*')])>
                        <i class="bi bi-wallet2 me-2"></i> Utang
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('receivables.index') }}" @class(['nav-link', 'active' => request()->routeIs('receivables.*')])>
                        <i class="bi bi-journal-text me-2"></i> Piutang
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('reminders.index') }}" @class(['nav-link', 'active' => request()->routeIs('reminders.*')])>
                        <i class="bi bi-bell me-2"></i> Pengingat
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('reports.index') }}" @class(['nav-link', 'active' => request()->routeIs('reports.*')])>
                        <i class="bi bi-graph-up me-2"></i> Laporan
                    </a>
                </li>

                <li class="nav-item mt-3">
                    <small class="text-secondary text-uppercase px-3">Pengaturan</small>
                </li>
                <li class="nav-item">
                    <a href="{{ route('users.index') }}" @class(['nav-link', 'active' => request()->routeIs('users.*')])>
                        <i class="bi bi-people me-2"></i> Kelola User
                    </a>
                </li>
            @endif
        </ul>
    </div>
</aside>
