<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// "stock" sengaja tidak ada di Fillable: stok hanya berubah lewat StockService.
#[Fillable(['code', 'name', 'category_id', 'unit', 'selling_price', 'min_stock', 'is_active'])]
class Product extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'selling_price' => 'integer',
            'min_stock' => 'integer',
            'stock' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function priceHistories(): HasMany
    {
        return $this->hasMany(ProductPriceHistory::class)->latest('id');
    }

    public function batches(): HasMany
    {
        return $this->hasMany(StockBatch::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    /**
     * Harga modal sekarang = modal batch tertua yang masih ada stoknya (FIFO).
     */
    public function currentCost(): ?int
    {
        return $this->batches()->availableFifo()->value('unit_cost');
    }

    /**
     * Modal dari barang masuk terakhir, dipakai kalau stok sedang habis.
     */
    public function lastCost(): ?int
    {
        return $this->batches()->latest('received_at')->latest('id')->value('unit_cost');
    }

    public function isLowStock(): bool
    {
        return $this->stock <= $this->min_stock;
    }

    /**
     * Stok menipis: stok sama dengan atau di bawah stok minimum.
     */
    public function scopeLowStock(Builder $query): void
    {
        $query->whereColumn('stock', '<=', 'min_stock');
    }

    /**
     * Cari berdasarkan nama atau kode/barcode.
     */
    public function scopeSearch(Builder $query, ?string $keyword): void
    {
        if (! $keyword) {
            return;
        }

        $query->where(function (Builder $query) use ($keyword) {
            $query->whereLike('name', "%{$keyword}%")
                ->orWhereLike('code', "%{$keyword}%");
        });
    }
}
