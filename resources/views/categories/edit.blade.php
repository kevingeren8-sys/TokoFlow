@extends('layouts.app')

@section('title', 'Edit Kategori')

@section('content')
<x-page-header title="Edit Kategori" :subtitle="$category->name" />

<div class="card border-0 shadow-sm" style="max-width: 32rem">
    <div class="card-body">
        <form method="POST" action="{{ route('categories.update', $category) }}">
            @csrf
            @method('PUT')

            <x-input name="name" label="Nama kategori" :value="$category->name" required />

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> Simpan</button>
                <a href="{{ route('categories.index') }}" class="btn btn-outline-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection
