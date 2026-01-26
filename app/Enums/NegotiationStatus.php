<?php

namespace App\Enums;

enum NegotiationStatus: string
{
    case PENDING = 'pending';
    case COUNTERED = 'countered';
    case APPROVED = 'approved';
    case REJECTED = 'rejected';
    case ACCEPTED = 'accepted';
    case EXPIRED = 'expired';

    public function label(): string
    {
        return match ($this) {
            self::PENDING => 'Menunggu Respon',
            self::COUNTERED => 'Penawaran Balik',
            self::APPROVED => 'Disetujui',
            self::REJECTED => 'Ditolak',
            self::ACCEPTED => 'Diterima',
            self::EXPIRED => 'Kadaluarsa',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::PENDING => 'warning',
            self::COUNTERED => 'info',
            self::APPROVED => 'success',
            self::REJECTED => 'danger',
            self::ACCEPTED => 'success',
            self::EXPIRED => 'gray',
        };
    }
}
