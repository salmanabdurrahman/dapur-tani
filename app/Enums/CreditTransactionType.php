<?php

namespace App\Enums;

enum CreditTransactionType: string
{
    case USAGE = 'usage';
    case PAYMENT = 'payment';
    case ADJUSTMENT = 'adjustment';

    public function label(): string
    {
        return match ($this) {
            self::USAGE => 'Penggunaan Kredit',
            self::PAYMENT => 'Pembayaran',
            self::ADJUSTMENT => 'Penyesuaian',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::USAGE => 'danger',
            self::PAYMENT => 'success',
            self::ADJUSTMENT => 'info',
        };
    }
}
