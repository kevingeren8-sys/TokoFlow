<aside class="sidebar offcanvas-lg offcanvas-start bg-white d-print-none" tabindex="-1" id="sidebar" aria-labelledby="sidebarLabel">
    <div class="offcanvas-header border-bottom">
        <h5 class="offcanvas-title fw-bold text-primary" id="sidebarLabel">
            <i class="bi bi-shop"></i> TokoFlow
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" data-bs-target="#sidebar" aria-label="Tutup"></button>
    </div>

    <div class="offcanvas-body p-3">
        <ul class="nav flex-column gap-1 w-100">
            {{-- Daftar menu ada di App\Support\MainMenu (dipakai juga oleh halaman Menu di HP) --}}
            @foreach (\App\Support\MainMenu::groupsFor(auth()->user()) as $group)
                @if ($group['title'])
                    <li class="nav-item mt-3">
                        <small class="text-secondary text-uppercase px-3">{{ $group['title'] }}</small>
                    </li>
                @endif
                @foreach ($group['items'] as $item)
                    <li class="nav-item">
                        <a href="{{ route($item['route']) }}" @class(['nav-link', 'active' => request()->routeIs($item['active'])])>
                            <i class="bi bi-{{ $item['icon'] }} me-2"></i> {{ $item['label'] }}
                        </a>
                    </li>
                @endforeach
            @endforeach
        </ul>
    </div>
</aside>
