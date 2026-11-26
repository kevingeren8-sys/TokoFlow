<?php

return [

    // Ditampilkan di struk penjualan.
    'shop_name' => 'TokoFlow',
    'shop_address' => '',

    // Utang/piutang yang jatuh tempo dalam sekian hari akan muncul di pengingat.
    'due_soon_days' => 3,

    // Lama tempo piutang (hari) untuk penjualan kredit, bisa diubah saat checkout.
    'receivable_days' => 14,

    // Jatuh tempo bawaan (hari) untuk barang masuk dengan pembayaran tempo, bisa diubah di form.
    'payable_days' => 30,

    // Saran satuan di form produk (satuan lain tetap boleh diketik).
    'units' => ['pcs', 'bungkus', 'botol', 'dus', 'kg', 'liter', 'sachet', 'renceng', 'pack', 'kaleng'],

];
