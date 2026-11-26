@extends('layouts.app')

@section('title', 'Tambah Supplier')

@section('content')
<x-page-header title="Tambah Supplier" />

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <form method="POST" action="{{ route('suppliers.store') }}">
            @csrf

            @include('suppliers.form')

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> Simpan</button>
                <a href="{{ route('suppliers.index') }}" class="btn btn-outline-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection
