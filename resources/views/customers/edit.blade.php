@extends('layouts.app')

@section('title', 'Edit Pelanggan')

@section('content')
<x-page-header title="Edit Pelanggan" :subtitle="$customer->name" />

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <form method="POST" action="{{ route('customers.update', $customer) }}">
            @csrf
            @method('PUT')

            @include('customers.form')

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> Simpan</button>
                <a href="{{ route('customers.index') }}" class="btn btn-outline-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection
