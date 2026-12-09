<?php

namespace App\Enums;

/** Penanda stok bahan baku (UC17 / FR-15): aman, hampir habis, atau habis. */
enum StatusStok: string
{
    case Aman = 'aman';
    case HampirHabis = 'hampir habis';
    case Habis = 'habis';

    /** Habis bila stok 0 atau kurang; hampir habis bila stok sama dengan atau di bawah batas minimum. */
    public static function dari(float|int|string $stok, float|int|string $batasMinimum): self
    {
        $stok = (float) $stok;
        $batasMinimum = (float) $batasMinimum;

        if ($stok <= 0) {
            return self::Habis;
        }

        return $stok <= $batasMinimum ? self::HampirHabis : self::Aman;
    }
}
