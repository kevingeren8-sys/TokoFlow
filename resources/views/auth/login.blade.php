@extends('layouts.guest')

@section('title', 'Login')

@section('content')
<div class="card shadow-sm border-0">
    <div class="card-body p-4 p-md-5">
        <h2 class="h5 fw-bold mb-3">Masuk ke akunmu</h2>

        <form method="POST" action="{{ route('login') }}">
            @csrf

            <x-input name="username" label="Username" autocomplete="username" autofocus required />
            <x-input name="password" label="Password" type="password" autocomplete="current-password" required />

            <div class="form-check mb-3">
                <input class="form-check-input" type="checkbox" name="remember" id="remember" value="1">
                <label class="form-check-label" for="remember">Ingat saya</label>
            </div>

            <button type="submit" class="btn btn-primary w-100">
                <i class="bi bi-box-arrow-in-right"></i> Masuk
            </button>
        </form>
    </div>
</div>

<p class="text-center text-secondary small mt-3">Belum punya akun? Minta dibuatkan oleh admin toko.</p>
@endsection
