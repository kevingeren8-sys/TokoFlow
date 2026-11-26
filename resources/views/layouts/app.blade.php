<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Dashboard') · TokoFlow</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    @include('partials.navbar')

    <div class="d-lg-flex">
        @include('partials.sidebar')

        <main class="tf-main flex-grow-1 p-3 p-lg-4" style="min-width: 0">
            <x-alerts />

            @yield('content')
        </main>
    </div>

    @include('partials.bottom-nav')
</body>
</html>
