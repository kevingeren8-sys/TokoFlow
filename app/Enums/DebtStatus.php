<?php

namespace App\Enums;

// Status utang (ke supplier) dan piutang (dari pelanggan).
enum DebtStatus: string
{
    case BelumLunas = 'belum_lunas';
    case Lunas = 'lunas';
    case Dibatalkan = 'dibatalkan'; // piutang dari penjualan yang di-void

    public function label(): string
    {
        return match ($this) {
            DebtStatus::BelumLunas => 'Belum lunas',
            DebtStatus::Lunas => 'Lunas',
            DebtStatus::Dibatalkan => 'Dibatalkan',
        };
    }
}
