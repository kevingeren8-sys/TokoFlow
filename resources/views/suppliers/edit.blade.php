@extends('layouts.app')

@section('title', 'Edit Supplier')

@section('content')
<x-page-header title="Edit Supplier" :subtitle="$supplier->name" />

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <form method="POST" action="{{ route('suppliers.update', $supplier) }}">
            @csrf
            @method('PUT')

            @include('suppliers.form')

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> Simpan</button>
                <a href="{{ route('suppliers.index') }}" class="btn btn-outline-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection
