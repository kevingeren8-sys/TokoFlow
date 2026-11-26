# TokoFlow – Web App Manajemen Toko dan Inventaris

TokoFlow adalah aplikasi web untuk mengelola **toko kelontong / minimarket**: produk, stok, harga modal dan
harga jual, transaksi penjualan, serta utang dan piutang dengan tanggal jatuh tempo. Tujuannya mengurangi
kesalahan pencatatan manual dan memudahkan pemilik memantau kondisi toko.

Dibuat untuk tugas mata kuliah Pemrograman Web.

## Fitur

| Menu | Isi |
|---|---|
| **Dashboard** | Omzet dan estimasi laba kotor hari ini & bulan ini, grafik omzet 30 hari, produk terlaris, pengingat jatuh tempo, stok menipis. Kasir melihat penjualannya sendiri hari ini. |
| **Kasir** | Scan barcode atau cari nama produk, keranjang, bayar **tunai** (uang dibayar & kembalian) atau **kredit** untuk pelanggan terdaftar (jadi piutang). Harga selalu dari sistem. Struk siap cetak. |
| **Riwayat Penjualan** | Kasir melihat penjualannya sendiri, admin melihat semua. Admin bisa **void** penjualan: stok kembali ke batch asalnya dan piutangnya dibatalkan. |
| **Produk & Kategori** | Kode/barcode (kosongkan untuk kode otomatis `TF0001`), satuan, harga jual, stok minimum, filter **stok menipis**. Perubahan harga jual tercatat di riwayat harga. Halaman produk menampilkan modal FIFO, margin, dan peringatan kalau harga jual di bawah modal. |
| **Barang Masuk & Supplier** | Pembelian dari supplier dengan banyak barang, **lunas** atau **tempo** (jadi utang). Setiap baris menjadi batch stok dengan modalnya sendiri (FIFO). |
| **Barang Keluar** | Barang rusak, kedaluwarsa, hilang, retur ke supplier, atau dipakai sendiri. Modalnya dicatat sebagai kerugian. |
| **Stok Opname** | Isi hasil hitung fisik, selisihnya disesuaikan otomatis. |
| **Riwayat Stok** | Semua perubahan stok beserta sumbernya. |
| **Utang & Piutang** | Daftar dengan status dan jatuh tempo (lewat / segera), pembayaran sebagian sampai lunas. |
| **Pengingat** | Utang/piutang yang jatuh tempo dalam 3 hari atau sudah lewat, dan produk stok menipis. Jumlahnya tampil di **lonceng** navbar. |
| **Laporan** | Untuk rentang tanggal: jumlah penjualan, omzet, HPP (FIFO), **estimasi laba kotor**, kerugian barang keluar, produk terlaris, omzet per jenis pembayaran, dan total harian. Bisa dicetak. |
| **Kelola User** | Admin menambah, mengubah, dan menonaktifkan akun admin/kasir. |

## Peran pengguna

| | Admin (pemilik) | Kasir |
|---|---|---|
| Kasir & struk | ✅ | ✅ |
| Riwayat penjualan | semua | milik sendiri |
| Lihat produk | ✅ | ✅ (tanpa modal) |
| Ubah produk & harga, barang masuk/keluar, opname | ✅ | ❌ |
| Void penjualan | ✅ | ❌ |
| Utang, piutang, pengingat, laporan | ✅ | ❌ |
| Kelola user | ✅ | ❌ |

Hak akses dicek di server (middleware `role:admin`, policy, dan Form Request), bukan hanya disembunyikan dari menu.

## Aturan penting

- **Uang** disimpan sebagai bilangan bulat Rupiah (tanpa desimal, tanpa PPN).
- **Harga jual tetap per produk.** Kasir tidak bisa mengubah harga atau memberi diskon. Hanya admin yang mengubah harga, dan setiap perubahan tercatat.
- **Harga modal FIFO.** Barang yang paling lama masuk terjual lebih dulu, jadi HPP setiap penjualan tepat.
- **Stok** hanya berubah lewat barang masuk, penjualan, void, barang keluar, dan stok opname. Setiap perubahan tercatat di Riwayat Stok.
- **Transaksi tidak bisa diedit atau dihapus.** Penjualan dibatalkan dengan void, kesalahan stok dikoreksi dengan stok opname.
- **Estimasi laba kotor = omzet − HPP.** Penjualan yang di-void tidak dihitung.

## Teknologi

- Laravel 13, PHP 8.5
- PostgreSQL (test memakai SQLite in-memory)
- Blade + Bootstrap 5 + Bootstrap Icons (lewat npm dan Vite)
- JavaScript biasa untuk pencarian produk, keranjang kasir, dan form barang masuk
- Grafik dibuat dengan HTML/CSS, tanpa library tambahan

## Kebutuhan

- PHP 8.5 dan Composer 2
- Node.js 24 dan npm
- PostgreSQL

## Cara instalasi

1. Clone repository dan masuk ke foldernya.
2. Install dependency:
   ```bash
   composer install
   npm install
   ```
3. Siapkan file `.env`:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
4. Buat database PostgreSQL:
   ```bash
   createdb -h 127.0.0.1 -U <user_postgres> tokoflow_web
   ```
5. Sesuaikan baris berikut di `.env`:
   ```
   APP_NAME=TokoFlow
   APP_LOCALE=id
   DB_CONNECTION=pgsql
   DB_HOST=127.0.0.1
   DB_PORT=5432
   DB_DATABASE=tokoflow_web
   DB_USERNAME=<user_postgres>
   DB_PASSWORD=<password_postgres>
   ```
6. Buat tabel:
   ```bash
   php artisan migrate
   ```
7. Buat akun admin (password diketik tersembunyi):
   ```bash
   php artisan app:create-admin
   ```
8. (Opsional) Isi data contoh: 20 produk, supplier, pelanggan, dan transaksi 30 hari terakhir.
   Perintah ini juga membuat akun **`kasir_demo`**. Password-nya acak dan **hanya ditampilkan sekali** di
   terminal, jadi langsung dicatat. Kalau lupa, admin bisa meresetnya di menu Kelola User.
   ```bash
   php artisan db:seed --class=SampleShopSeeder
   ```
   Aman dijalankan ulang: data tidak dobel, dan transaksi contoh tidak dibuat kalau sudah ada transaksi.
9. Build tampilan dan jalankan:
   ```bash
   npm run build
   php artisan serve
   ```
   Buka <http://127.0.0.1:8000> lalu login dengan username dan password admin.

Pengaturan toko (nama dan alamat di struk, batas "segera jatuh tempo", lama tempo bawaan) ada di `config/toko.php`.

## Perintah lain

| Perintah | Kegunaan |
|---|---|
| `npm run dev` | Mode pengembangan (tampilan otomatis diperbarui) |
| `php artisan test` | Menjalankan semua feature test |
| `vendor/bin/pint` | Merapikan format kode PHP |

## Struktur folder

```
app/
  Console/Commands/   perintah artisan (app:create-admin)
  Enums/              Role, status penjualan, jenis pembayaran, alasan barang keluar, dll.
  Http/Controllers/   controller tipis
  Http/Requests/      semua validasi form
  Models/             model Eloquent
  Policies/           SalePolicy (kasir hanya melihat penjualannya sendiri)
  Services/           logika bisnis: StockService (FIFO), SaleService, PurchaseService, ReportService, dll.
config/toko.php       pengaturan toko
database/seeders/     SampleShopSeeder (data contoh)
lang/id/              pesan validasi bahasa Indonesia
resources/views/      tampilan Blade (layouts, partials, components)
resources/js/         JavaScript kasir, pencarian, dan form
tests/Feature/        feature test per alur utama
```

## Screenshot

Memakai data contoh dari `SampleShopSeeder`. File ada di folder `docs/screenshots/`.

### Dashboard admin
Banner omzet hari ini, ikon cepat, laba kotor hari ini & bulan ini, dan grafik omzet 30 hari.

![Dashboard admin](docs/screenshots/01-dashboard.jpg)

### Kasir
Scan barcode atau ketik nama produk, lalu barang langsung masuk keranjang. Harga selalu dari sistem, dan kembalian dihitung otomatis.

![Halaman kasir](docs/screenshots/02-kasir.jpg)

### Struk penjualan

![Struk penjualan](docs/screenshots/03-struk.jpg)

### Detail produk
Harga modal FIFO, margin, batch stok, dan perubahan stok terakhir.

![Detail produk](docs/screenshots/04-produk-detail.jpg)

### Piutang
Status jatuh tempo: merah = lewat, kuning = segera.

![Daftar piutang](docs/screenshots/05-piutang.jpg)

### Laporan
Omzet, HPP, estimasi laba kotor, kerugian barang keluar, grafik harian, dan produk terlaris.

![Laporan penjualan](docs/screenshots/06-laporan.jpg)
