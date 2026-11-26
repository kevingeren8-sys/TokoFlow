{{-- Form yang sama dipakai untuk tambah dan edit produk --}}
@php
    $isEdit = isset($product);
    $categoryOptions = ['' => '-- Pilih kategori --'] + $categories->pluck('name', 'id')->all();
@endphp

@if ($categories->isEmpty())
    <div class="alert alert-warning">
        Belum ada kategori. <a href="{{ route('categories.index') }}">Tambah kategori dulu</a>.
    </div>
@endif

<div class="row">
    <div class="col-md-6">
        <x-input name="code" label="Kode / Barcode" :value="$product->code ?? null" autocomplete="off"
                 :placeholder="$isEdit ? null : 'Scan atau ketik barcode'"
                 :help="$isEdit ? 'Barcode kemasan atau kode otomatis.' : 'Kosongkan kalau barang tidak punya barcode, nanti otomatis jadi '.$nextCode.'.'"
                 :required="$isEdit" />
    </div>
    <div class="col-md-6">
        <x-input name="name" label="Nama produk" :value="$product->name ?? null" required />
    </div>
    <div class="col-md-6">
        <x-select name="category_id" label="Kategori" :options="$categoryOptions" :selected="$product->category_id ?? null" required />
    </div>
    <div class="col-md-6">
        <x-input name="unit" label="Satuan" :value="$product->unit ?? 'pcs'" list="unit-options" required />
        <datalist id="unit-options">
            @foreach ($units as $unit)
                <option value="{{ $unit }}">
            @endforeach
        </datalist>
    </div>

    @unless ($isEdit)
        <div class="col-md-6">
            <x-input name="selling_price" type="number" label="Harga jual (Rp)" min="0" step="1"
                     help="Angka saja tanpa titik, misalnya 3500." required />
        </div>
    @endunless

    <div class="col-md-6">
        <x-input name="min_stock" type="number" label="Stok minimum" :value="$product->min_stock ?? 5" min="0" step="1"
                 help="Produk ditandai stok menipis kalau stoknya sama atau di bawah angka ini." required />
    </div>

    <div class="col-12">
        <div class="form-check form-switch mb-3">
            <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" value="1"
                   @checked(old('is_active', $product->is_active ?? true))>
            <label class="form-check-label" for="is_active">Produk aktif (dijual di kasir)</label>
        </div>
    </div>
</div>

@if ($isEdit)
    <p class="text-secondary small">
        <i class="bi bi-info-circle"></i> Harga jual diubah lewat tombol "Ubah harga jual" di halaman detail produk,
        supaya setiap perubahan tercatat. Stok berubah lewat barang masuk, barang keluar, penjualan, atau stok opname.
    </p>
@else
    <p class="text-secondary small">
        <i class="bi bi-info-circle"></i> Stok awal 0. Stok bertambah lewat Barang Masuk.
    </p>
@endif
