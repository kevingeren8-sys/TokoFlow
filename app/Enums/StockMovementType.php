<?php

namespace App\Enums;

enum StockMovementType: string
{
    case Purchase = 'purchase';
    case Sale = 'sale';
    case SaleVoid = 'sale_void';
    case StockOut = 'stock_out';
    case Adjustment = 'adjustment';

    public function label(): string
    {
        return match ($this) {
            StockMovementType::Purchase => 'Barang masuk',
            StockMovementType::Sale => 'Penjualan',
            StockMovementType::SaleVoid => 'Pembatalan penjualan',
            StockMovementType::StockOut => 'Barang keluar',
            StockMovementType::Adjustment => 'Stok opname',
        };
    }
}
