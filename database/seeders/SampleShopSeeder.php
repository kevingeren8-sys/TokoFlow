<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Category;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\Supplier;
use App\Models\User;
use App\Services\ProductService;
use App\Services\PurchaseService;
use App\Services\SaleService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Data contoh toko kelontong untuk demo/presentasi.
 *
 * Jalankan: php artisan db:seed --class=SampleShopSeeder
 *
 * - Aman dijalankan ulang: data master memakai firstOrCreate, dan transaksi contoh
 *   hanya dibuat kalau belum ada barang masuk dan penjualan sama sekali.
 * - Tidak menghapus data apa pun.
 * - Semua transaksi dibuat lewat service yang sama dengan aplikasi,
 *   jadi stok, batch FIFO, dan HPP-nya benar.
 */
class SampleShopSeeder extends Seeder
{
    private const NOTE = 'Data contoh TokoFlow';

    /**
     * [nama, kode (null = otomatis TF...), kategori, satuan, harga jual, stok minimum, modal, stok awal]
     */
    private const PRODUCTS = [
        ['Indomie Goreng', '089686010947', 'Mie Instan', 'bungkus', 3500, 20, 2800, 200],
        ['Indomie Soto', '089686010015', 'Mie Instan', 'bungkus', 3300, 20, 2700, 120],
        ['Mie Sedaap Goreng', '8998866200301', 'Mie Instan', 'bungkus', 3400, 15, 2750, 100],
        ['Aqua 600ml', '8886008101053', 'Minuman', 'botol', 4000, 24, 3000, 120],
        ['Le Minerale 600ml', '8996001600269', 'Minuman', 'botol', 3500, 24, 2600, 96],
        ['Teh Botol Sosro 450ml', '8992761111113', 'Minuman', 'botol', 5000, 12, 3900, 60],
        ['Kopi Kapal Api Mix', '8991002101425', 'Minuman', 'sachet', 1500, 30, 1150, 150],
        ['Beras Curah', null, 'Sembako', 'kg', 14000, 20, 12000, 100],
        ['Telur Ayam', null, 'Sembako', 'kg', 29000, 10, 26000, 30],
        ['Gula Pasir 1kg', '8993093665247', 'Sembako', 'bungkus', 18000, 10, 15500, 40],
        ['Minyak Goreng 1L', '8992628020152', 'Sembako', 'botol', 21000, 10, 18500, 24],
        ['Gas LPG 3kg', null, 'Sembako', 'tabung', 22000, 5, 19000, 12],
        ['Chitato 68g', '089686600346', 'Snack', 'bungkus', 10500, 10, 8500, 40],
        ['Oreo 133g', '8992760221028', 'Snack', 'bungkus', 9000, 10, 7200, 40],
        ['Roti Tawar', '8996001302385', 'Snack', 'bungkus', 16000, 5, 13500, 12],
        ['Sampoerna Mild 16', '8999909096004', 'Rokok', 'bungkus', 32000, 10, 29500, 50],
        ['Gudang Garam Filter 12', '8998989100120', 'Rokok', 'bungkus', 25000, 10, 22800, 50],
        ['Sabun Lifebuoy 75g', '8999999036720', 'Kebutuhan Rumah', 'pcs', 4500, 10, 3600, 48],
        ['Pepsodent 190g', '8999999706081', 'Kebutuhan Rumah', 'pcs', 12500, 6, 10500, 24],
        ['Rinso 800g', '8999999390235', 'Kebutuhan Rumah', 'bungkus', 23000, 6, 20000, 20],
    ];

    private const SUPPLIERS = [
        ['CV Sumber Rejeki', '081234567890', 'Jl. Pasar Baru No. 12'],
        ['Agen Minuman Segar', '081298765432', 'Jl. Raya Timur No. 5'],
        ['Toko Grosir Jaya', '085611112222', 'Kompleks Ruko Sentosa B-3'],
    ];

    public function run(): void
    {
        $admin = User::where('role', Role::Admin)->where('is_active', true)->orderBy('id')->first();

        if (! $admin) {
            throw new RuntimeException('Belum ada admin. Jalankan dulu: php artisan app:create-admin');
        }

        $kasir = $this->seedKasirDemo();
        $products = $this->seedMasterData();

        if (Purchase::exists() || Sale::exists()) {
            $this->command?->warn('Data transaksi sudah ada, jadi transaksi contoh tidak dibuat lagi.');

            return;
        }

        // Kunci angka acak supaya data contoh selalu sama setiap kali dibuat.
        mt_srand(2026);

        try {
            DB::transaction(fn () => $this->seedTransactions($admin, $kasir, $products));
        } finally {
            Carbon::setTestNow(); // kembalikan jam ke waktu sekarang
        }

        $this->command?->info('Transaksi contoh 30 hari terakhir berhasil dibuat.');
    }

    private function seedKasirDemo(): User
    {
        $kasir = User::where('username', 'kasir_demo')->first();

        if ($kasir) {
            $this->command?->line('Akun kasir_demo sudah ada (password tidak diubah).');

            return $kasir;
        }

        // Password acak, hanya ditampilkan sekali di terminal. Admin bisa meresetnya di Kelola User.
        $password = Str::password(12, symbols: false);

        $kasir = User::create([
            'name' => 'Kasir Demo',
            'username' => 'kasir_demo',
            'password' => $password,
            'role' => Role::Kasir,
            'is_active' => true,
        ]);

        $this->command?->warn("Akun kasir demo dibuat. Username: kasir_demo, password: {$password}");
        $this->command?->warn('Catat password ini sekarang, karena tidak akan ditampilkan lagi.');

        return $kasir;
    }

    /**
     * @return array<string, array{product: Product, cost: int, initial: int}>
     */
    private function seedMasterData(): array
    {
        $productService = app(ProductService::class);
        $products = [];

        foreach (self::PRODUCTS as [$name, $code, $categoryName, $unit, $price, $minStock, $cost, $initial]) {
            $category = Category::firstOrCreate(['name' => $categoryName]);

            $product = Product::where('name', $name)->first()
                ?? $productService->create([
                    'code' => $code,
                    'name' => $name,
                    'category_id' => $category->id,
                    'unit' => $unit,
                    'selling_price' => $price,
                    'min_stock' => $minStock,
                    'is_active' => true,
                ]);

            $products[$name] = ['product' => $product, 'cost' => $cost, 'initial' => $initial];
        }

        foreach (self::SUPPLIERS as [$name, $phone, $address]) {
            Supplier::firstOrCreate(['name' => $name], ['phone' => $phone, 'address' => $address, 'is_active' => true]);
        }

        $this->command?->line('Kategori, produk, dan supplier contoh siap.');

        return $products;
    }

    private function seedTransactions(User $admin, User $kasir, array $products): void
    {
        $suppliers = Supplier::whereIn('name', array_column(self::SUPPLIERS, 0))->get()->keyBy('name');

        // 30 hari lalu: stok awal
        $this->travelTo(30, 8);
        $this->purchase($admin, $suppliers['CV Sumber Rejeki'], collect($products)
            ->map(fn ($row) => ['product_id' => $row['product']->id, 'quantity' => $row['initial'], 'unit_cost' => $row['cost']])
            ->values()
            ->all());

        $sales = [];
        for ($daysAgo = 29; $daysAgo >= 0; $daysAgo--) {
            if ($daysAgo === 15) {
                // Restock minuman
                $this->travelTo($daysAgo, 7);
                $this->purchase($admin, $suppliers['Agen Minuman Segar'], [
                    ['product_id' => $products['Aqua 600ml']['product']->id, 'quantity' => 48, 'unit_cost' => 3000],
                    ['product_id' => $products['Teh Botol Sosro 450ml']['product']->id, 'quantity' => 24, 'unit_cost' => 4000],
                    ['product_id' => $products['Le Minerale 600ml']['product']->id, 'quantity' => 48, 'unit_cost' => 2650],
                ]);
            }

            if ($daysAgo === 3) {
                // Restock dengan modal minyak goreng naik (di atas harga jual, untuk contoh peringatan)
                $this->travelTo($daysAgo, 7);
                $this->purchase($admin, $suppliers['Toko Grosir Jaya'], [
                    ['product_id' => $products['Minyak Goreng 1L']['product']->id, 'quantity' => 12, 'unit_cost' => 21500],
                    ['product_id' => $products['Gula Pasir 1kg']['product']->id, 'quantity' => 20, 'unit_cost' => 15800],
                    ['product_id' => $products['Indomie Goreng']['product']->id, 'quantity' => 80, 'unit_cost' => 2850],
                ]);
            }

            // 2-5 penjualan tunai setiap hari
            $salesToday = mt_rand(2, 5);
            for ($i = 0; $i < $salesToday; $i++) {
                $this->travelTo($daysAgo, 8 + mt_rand(0, 12), mt_rand(0, 59));
                $sale = $this->sell(mt_rand(1, 4) === 1 ? $admin : $kasir, $products);

                if ($sale) {
                    $sales[] = $sale;
                }
            }
        }

        // Satu penjualan di-void (salah input)
        $this->travelTo(10, 21);
        $toVoid = collect($sales)->first(fn (Sale $sale) => $sale->created_at->isSameDay(today()));
        if ($toVoid) {
            app(SaleService::class)->void($toVoid, 'Salah input barang', $admin);
        }
    }

    /**
     * Satu penjualan tunai acak 1-3 macam barang. Barang yang stoknya kurang dilewati.
     */
    private function sell(User $cashier, array $products): ?Sale
    {
        $items = [];
        // array_rand mengembalikan satu nilai (bukan array) kalau yang diambil cuma 1, jadi dibungkus (array).
        foreach ((array) array_rand($products, mt_rand(1, 3)) as $name) {
            $product = $products[$name]['product']->fresh();
            $quantity = $product->unit === 'kg' ? mt_rand(1, 3) : mt_rand(1, 4);

            if ($product->stock >= $quantity) {
                $items[] = ['product_id' => $product->id, 'quantity' => $quantity];
            }
        }

        if ($items === []) {
            return null;
        }

        return app(SaleService::class)->checkout(['items' => $items, 'paid_amount' => 500000], $cashier);
    }

    private function purchase(User $admin, Supplier $supplier, array $items): void
    {
        app(PurchaseService::class)->create([
            'supplier_id' => $supplier->id,
            'invoice_number' => 'FK-'.today()->format('ymd'),
            'purchase_date' => today()->toDateString(),
            'notes' => self::NOTE,
            'items' => $items,
        ], $admin);
    }

    /**
     * "Mundurkan jam" ke beberapa hari lalu, supaya tanggal transaksi dan nomor dokumennya cocok.
     */
    private function travelTo(int $daysAgo, int $hour, int $minute = 0): void
    {
        Carbon::setTestNow();
        $realNow = now();

        // Untuk hari ini, jangan sampai jam transaksinya belum terjadi.
        $time = today()->subDays($daysAgo)->setTime($hour, $minute);
        if ($time->gt($realNow)) {
            $time = $realNow->copy()->subMinutes(mt_rand(1, 30));
        }

        Carbon::setTestNow($time);
    }
}
