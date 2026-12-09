<?php

namespace App\Enums;

enum MetodePembayaran: string
{
    case Tunai = 'tunai';
    case Transfer = 'transfer';
    case Qris = 'QRIS';
    case Platform = 'platform';

    public function label(): string
    {
        return match ($this) {
            self::Tunai => 'Tunai',
            self::Transfer => 'Transfer',
            self::Qris => 'QRIS',
            self::Platform => 'Platform',
        };
    }
}
