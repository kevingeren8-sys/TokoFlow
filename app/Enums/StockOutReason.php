<?php

namespace App\Enums;

enum StockOutReason: string
{
    case Rusak = 'rusak';
    case Kedaluwarsa = 'kedaluwarsa';
    case Hilang = 'hilang';
    case ReturSupplier = 'retur_supplier';
    case PemakaianSendiri = 'pemakaian_sendiri';

    public function label(): string
    {
        return match ($this) {
            StockOutReason::Rusak => 'Rusak',
            StockOutReason::Kedaluwarsa => 'Kedaluwarsa',
            StockOutReason::Hilang => 'Hilang',
            StockOutReason::ReturSupplier => 'Retur ke supplier',
            StockOutReason::PemakaianSendiri => 'Pemakaian sendiri',
        };
    }
}
