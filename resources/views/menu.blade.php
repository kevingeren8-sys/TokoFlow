@extends('layouts.app')

@section('title', 'Menu')

@section('content')
{{-- Halaman Menu untuk HP: profil singkat + semua menu dalam daftar berkelompok --}}
@php $user = auth()->user(); @endphp

<div class="card border-0 shadow-sm mb-3">
    <div class="card-body d-flex align-items-center gap-3">
        <div class="tf-icon-tile fw-bold fs-4 flex-shrink-0" style="width: 3.75rem; height: 3.75rem">
            {{ strtoupper(mb_substr($user->name, 0, 1)) }}
        </div>
        <div>
            <div class="fw-bold fs-5">{{ $user->name }}</div>
            <div class="text-secondary small">{{ '@'.$user->username }}</div>
            <span class="badge text-bg-primary">{{ $user->role->label() }}</span>
        </div>
    </div>
</div>

@foreach (\App\Support\MainMenu::groupsFor($user) as $group)
    <h2 class="h6 fw-bold mt-4 mb-2">{{ $group['title'] ?? 'Utama' }}</h2>
    <div class="card border-0 shadow-sm overflow-hidden">
        @foreach ($group['items'] as $item)
            <a href="{{ route($item['route']) }}" class="tf-menu-item">
                <span class="tf-menu-icon"><i class="bi bi-{{ $item['icon'] }}"></i></span>
                <span class="fw-semibold">{{ $item['label'] }}</span>
                <i class="bi bi-chevron-right"></i>
            </a>
        @endforeach
    </div>
@endforeach

<form method="POST" action="{{ route('logout') }}" class="mt-4">
    @csrf
    <button type="submit" class="btn btn-outline-danger w-100">
        <i class="bi bi-box-arrow-right"></i> Keluar
    </button>
</form>
@endsection
