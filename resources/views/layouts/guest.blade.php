<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'TokoFlow') · TokoFlow</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-body-tertiary">
    <main class="container py-5">
        <div class="row justify-content-center">
            <div class="col-12 col-sm-10 col-md-6 col-lg-4">
                <div class="text-center mb-4">
                    <i class="bi bi-shop text-primary fs-1"></i>
                    <h1 class="h3 fw-bold mb-0">TokoFlow</h1>
                    <p class="text-secondary">Manajemen toko dan inventaris</p>
                </div>

                <x-alerts />

                @yield('content')
            </div>
        </div>
    </main>
</body>
</html>
