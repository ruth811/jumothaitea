<?php

namespace App\Enums;

/** Enumerasi Peran (Class Diagram Minggu 2; PENGGUNA.peran pada ERD). */
enum Peran: string
{
    case Waiter = 'waiter';
    case Barista = 'barista';
    case Owner = 'owner';

    public function label(): string
    {
        return match ($this) {
            self::Waiter => 'Waiter',
            self::Barista => 'Barista',
            self::Owner => 'Owner',
        };
    }

    /** Alamat halaman awal setiap peran setelah login. */
    public function halamanAwal(): string
    {
        return match ($this) {
            self::Waiter => '/waiter/pesanan/baru',
            self::Barista => '/barista/antrean',
            self::Owner => '/owner',
        };
    }
}
