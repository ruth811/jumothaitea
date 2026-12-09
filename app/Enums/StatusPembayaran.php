<?php

namespace App\Enums;

/** Status pembayaran: hanya dua nilai, tanpa status penolakan (SRS v2.0 Subbab 3.2). */
enum StatusPembayaran: string
{
    case BelumDikonfirmasi = 'belum dikonfirmasi';
    case Lunas = 'lunas';

    public function label(): string
    {
        return match ($this) {
            self::BelumDikonfirmasi => 'Belum dikonfirmasi',
            self::Lunas => 'Lunas',
        };
    }

    public function kelasBadge(): string
    {
        return $this === self::Lunas ? 'b-done' : 'b-wait';
    }
}
