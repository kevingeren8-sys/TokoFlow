<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Akses ditolak · TokoFlow</title>
    @vite(['resources/css/app.css'])
</head>
<body class="bg-body-tertiary">
    <main class="container py-5 text-center">
        <i class="bi bi-shield-lock text-danger" style="font-size: 4rem"></i>
        <h1 class="h3 fw-bold mt-3">403 · Akses ditolak</h1>
        <p class="text-secondary">{{ $exception->getMessage() ?: 'Kamu tidak punya akses ke halaman ini.' }}</p>
        <a href="{{ url('/dashboard') }}" class="btn btn-primary">Kembali ke Dashboard</a>
    </main>
</body>
</html>
