<?php

namespace App\Enums;

enum PaymentType: string
{
    case Lunas = 'lunas';
    case Tempo = 'tempo';

    public function label(): string
    {
        return match ($this) {
            PaymentType::Lunas => 'Lunas',
            PaymentType::Tempo => 'Tempo',
        };
    }
}
