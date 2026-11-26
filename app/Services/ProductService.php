<?php

namespace App\Services;

use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ProductService
{
    public function create(array $data): Product
    {
        return DB::transaction(function () use ($data) {
            // Barang tanpa barcode dapat kode otomatis TF0001, TF0002, ...
            if (empty($data['code'])) {
                $data['code'] = $this->nextAutoCode();
            }

            return Product::create($data);
        });
    }

    /**
     * Harga jual dan stok tidak diubah di sini.
     */
    public function update(Product $product, array $data): Product
    {
        $product->update([
            'code' => $data['code'],
            'name' => $data['name'],
            'category_id' => $data['category_id'],
            'unit' => $data['unit'],
            'min_stock' => $data['min_stock'],
            'is_active' => $data['is_active'],
        ]);

        return $product;
    }

    /**
     * Ubah harga jual dan simpan riwayatnya (harga lama, harga baru, user, waktu).
     * Mengembalikan false kalau harganya sama dengan harga sekarang.
     */
    public function changePrice(Product $product, int $newPrice, User $user): bool
    {
        return DB::transaction(function () use ($product, $newPrice, $user) {
            $product = Product::lockForUpdate()->findOrFail($product->id);

            if ($product->selling_price === $newPrice) {
                return false;
            }

            $product->priceHistories()->create([
                'user_id' => $user->id,
                'old_price' => $product->selling_price,
                'new_price' => $newPrice,
            ]);

            $product->update(['selling_price' => $newPrice]);

            return true;
        });
    }

    public function nextAutoCode(): string
    {
        $lastNumber = Product::where('code', 'like', 'TF%')
            ->pluck('code')
            ->map(fn ($code) => (int) substr($code, 2))
            ->max() ?? 0;

        return 'TF'.str_pad($lastNumber + 1, 4, '0', STR_PAD_LEFT);
    }
}
