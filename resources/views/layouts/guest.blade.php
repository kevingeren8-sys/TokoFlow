<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'TokoFlow') · TokoFlow</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    {{-- Latar biru di atas, kartu login di tengah --}}
    <div class="tf-hero rounded-0 position-absolute top-0 start-0 w-100" style="height: 45vh"></div>

    <main class="container position-relative py-5">
        <div class="row justify-content-center">
            <div class="col-12 col-sm-10 col-md-6 col-lg-4">
                <div class="text-center text-white mb-4">
                    <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-white text-primary mb-2"
                          style="width: 4.5rem; height: 4.5rem; font-size: 2rem">
                        <i class="bi bi-shop"></i>
                    </span>
                    <h1 class="h2 fw-bold mb-0">TokoFlow</h1>
                    <p class="text-white-50 mb-0">Manajemen toko dan inventaris</p>
                </div>

                <x-alerts />

                @yield('content')
            </div>
        </div>
    </main>
</body>
</html>
