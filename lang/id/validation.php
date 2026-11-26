<?php

// Pesan validasi Bahasa Indonesia untuk aturan yang dipakai di aplikasi ini.
// Aturan lain otomatis memakai pesan bawaan (bahasa Inggris).

return [
    'after_or_equal' => ':attribute tidak boleh sebelum :date.',
    'alpha_dash' => ':attribute hanya boleh berisi huruf, angka, tanda hubung, dan garis bawah.',
    'array' => ':attribute tidak valid.',
    'before_or_equal' => ':attribute tidak boleh setelah :date.',
    'boolean' => ':attribute harus bernilai ya atau tidak.',
    'date' => ':attribute bukan tanggal yang valid.',
    'confirmed' => 'Konfirmasi :attribute tidak cocok.',
    'exists' => ':attribute yang dipilih tidak ditemukan.',
    'in' => ':attribute yang dipilih tidak valid.',
    'integer' => ':attribute harus berupa angka bulat.',
    'max' => [
        'numeric' => ':attribute maksimal :max.',
        'string' => ':attribute maksimal :max karakter.',
    ],
    'min' => [
        'numeric' => ':attribute minimal :min.',
        'string' => ':attribute minimal :min karakter.',
    ],
    'required' => ':attribute wajib diisi.',
    'required_if' => ':attribute wajib diisi kalau :other :value.',
    'string' => ':attribute harus berupa teks.',
    'unique' => ':attribute sudah dipakai.',

    'attributes' => [
        'name' => 'Nama',
        'username' => 'Username',
        'password' => 'Password',
        'role' => 'Role',
        'is_active' => 'Status aktif',
        'code' => 'Kode / Barcode',
        'category_id' => 'Kategori',
        'unit' => 'Satuan',
        'selling_price' => 'Harga jual',
        'min_stock' => 'Stok minimum',
        'phone' => 'Nomor HP',
        'address' => 'Alamat',
        'notes' => 'Catatan',
        'reason' => 'Alasan',
        'supplier_id' => 'Supplier',
        'invoice_number' => 'Nomor faktur',
        'purchase_date' => 'Tanggal barang masuk',
        'items' => 'Daftar barang',
        'items.*.product_id' => 'Produk',
        'items.*.quantity' => 'Jumlah',
        'items.*.unit_cost' => 'Modal per unit',
        'product_id' => 'Produk',
        'quantity' => 'Jumlah',
        'note' => 'Catatan',
        'paid_amount' => 'Uang dibayar',
    ],

    'values' => [
        'purchase_date' => ['today' => 'hari ini'],
    ],
];
