<?php

namespace App\Enums;

enum SalePaymentType: string
{
    case Tunai = 'tunai';
    case Kredit = 'kredit';

    public function label(): string
    {
        return match ($this) {
            SalePaymentType::Tunai => 'Tunai',
            SalePaymentType::Kredit => 'Kredit',
        };
    }
}
