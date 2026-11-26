# TokoFlow – Web App Manajemen Toko dan Inventaris

TokoFlow adalah aplikasi web untuk membantu **toko kelontong / minimarket** mengelola operasional sehari-hari
dalam satu platform: produk dan stok, barang masuk dari supplier, harga modal dan harga jual, serta transaksi
penjualan di kasir. Harga modal dihitung dengan metode **FIFO** sehingga estimasi laba lebih akurat.

**Tujuan:** mengurangi kesalahan pencatatan manual dan memudahkan pemilik memantau penjualan, stok, dan
keuntungan toko.

Dibuat untuk tugas mata kuliah Pemrograman Web.

## Fitur

| Menu | Isi |
|---|---|
| **Dashboard** | Omzet dan estimasi laba kotor hari ini & bulan ini, grafik omzet 30 hari, produk terlaris, dan stok menipis. Kasir melihat penjualannya sendiri hari ini. |
| **Kasir** | Scan barcode atau cari nama produk, keranjang, bayar **tunai** (uang dibayar & kembalian otomatis). Harga selalu dari sistem. Struk siap cetak. |
| **Riwayat Penjualan** | Kasir melihat penjualannya sendiri, admin melihat semua. Admin bisa **void** penjualan: stok kembali ke batch asalnya. |
| **Produk & Kategori** | Kode/barcode (kosongkan untuk kode otomatis `TF0001`), satuan, harga jual, stok minimum, filter **stok menipis**. Perubahan harga jual tercatat di riwayat harga. Halaman produk menampilkan modal FIFO, margin, dan peringatan kalau harga jual di bawah modal. |
| **Barang Masuk & Supplier** | Pembelian dari supplier dengan banyak barang. Setiap baris menjadi batch stok dengan modalnya sendiri (FIFO). |
| **Riwayat Stok** | Semua perubahan stok (barang masuk, penjualan, void) beserta sumbernya. |
| **Stok menipis** | Produk yang stoknya di bawah stok minimum tampil di dashboard dan **lonceng** navbar, dan bisa difilter di daftar produk. |
| **Laporan** | Untuk rentang tanggal: jumlah penjualan, omzet, HPP (FIFO), **estimasi laba kotor**, produk terlaris, dan total harian. Bisa dicetak. |
| **Kelola User** | Admin menambah, mengubah, dan menonaktifkan akun admin/kasir. |

## Peran pengguna

| | Admin (pemilik) | Kasir |
|---|---|---|
| Kasir & struk | ✅ | ✅ |
| Riwayat penjualan | semua | milik sendiri |
| Lihat produk | ✅ | ✅ (tanpa modal) |
| Ubah produk & harga, barang masuk, supplier | ✅ | ❌ |
| Void penjualan | ✅ | ❌ |
| Riwayat stok, laporan | ✅ | ❌ |
| Kelola user | ✅ | ❌ |

Hak akses dicek di server (middleware `role:admin`, policy, dan Form Request), bukan hanya disembunyikan dari menu.

## Aturan penting

- **Uang** disimpan sebagai bilangan bulat Rupiah (tanpa desimal, tanpa PPN).
- **Harga jual tetap per produk.** Kasir tidak bisa mengubah harga atau memberi diskon. Hanya admin yang mengubah harga, dan setiap perubahan tercatat.
- **Harga modal FIFO.** Barang yang paling lama masuk terjual lebih dulu, jadi HPP setiap penjualan tepat.
- **Stok** hanya berubah lewat 3 kejadian: barang masuk (bertambah), penjualan (berkurang), dan void (kembali). Semuanya tercatat di Riwayat Stok.
- **Transaksi tidak bisa diedit atau dihapus.** Penjualan yang salah dibatalkan dengan void.
- **Estimasi laba kotor = omzet − HPP.** Penjualan yang di-void tidak dihitung.

## Rencana pengembangan

Fitur berikut sengaja belum dibuat supaya versi ini tetap sederhana:

- Utang ke supplier dan piutang pelanggan (penjualan kredit) dengan pengingat jatuh tempo
- Barang keluar (rusak, kedaluwarsa, retur) dan stok opname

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
8. (Opsional) Isi data contoh: 20 produk, supplier, dan transaksi 30 hari terakhir.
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
  Enums/              Role, status penjualan, jenis perubahan stok
  Http/Controllers/   controller tipis
  Http/Requests/      semua validasi form
  Models/             model Eloquent
  Policies/           SalePolicy (kasir hanya melihat penjualannya sendiri)
  Services/           logika bisnis: StockService (FIFO), SaleService, PurchaseService, ReportService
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

### Laporan
Omzet, HPP, estimasi laba kotor, grafik harian, dan produk terlaris.

![Laporan penjualan](docs/screenshots/05-laporan.jpg)

### Pengingat stok menipis
Lonceng di navbar menghitung produk yang stoknya sama atau di bawah stok minimum. Kliknya membuka daftar produk dengan filter **Stok menipis**.

![Pengingat stok menipis](docs/screenshots/06-stok-menipis.jpg)
