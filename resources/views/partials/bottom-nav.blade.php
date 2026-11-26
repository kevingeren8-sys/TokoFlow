{{-- Navigasi bawah, hanya tampil di HP/tablet (di bawah lg). Kasir di tengah dibuat menonjol. --}}
<nav class="tf-bottom-nav d-lg-none d-print-none" aria-label="Navigasi utama">
    <a href="{{ route('dashboard') }}" @class(['active' => request()->routeIs('dashboard')])>
        <i class="bi bi-house-door"></i> Beranda
    </a>
    <a href="{{ route('products.index') }}" @class(['active' => request()->routeIs('products.*')])>
        <i class="bi bi-box-seam"></i> Produk
    </a>
    <a href="{{ route('pos.index') }}" @class(['tf-bottom-nav-main', 'active' => request()->routeIs('pos.*')])>
        <i class="bi bi-cart3"></i> Kasir
    </a>
    <a href="{{ route('sales.index') }}" @class(['active' => request()->routeIs('sales.*')])>
        <i class="bi bi-receipt"></i> Riwayat
    </a>
    <a href="{{ route('menu') }}" @class(['active' => request()->routeIs('menu')])>
        <i class="bi bi-grid"></i> Menu
    </a>
</nav>
