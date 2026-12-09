<?php

namespace App\Services;

use InvalidArgumentException;

/**
 * Menghitung kembalian pembayaran tunai (FR-12, UC13, SQ3).
 *
 * Kelas ini murni PHP (tanpa CodeIgniter) agar mudah diuji. Hitungan memakai sen (bilangan bulat)
 * supaya tidak ada selisih pembulatan pecahan desimal (NFR-07).
 */
final class KembalianCalculator
{
    /**
     * @throws InvalidArgumentException bila nominal tidak valid atau uang diterima kurang dari total (NFR-05).
     */
    public static function hitung(float|int|string $uangDiterima, float|int|string $totalTagihan): float
    {
        if (! is_numeric($uangDiterima) || ! is_numeric($totalTagihan)) {
            throw new InvalidArgumentException('Nominal harus berupa angka.');
        }

        $uang = self::keSen($uangDiterima);
        $total = self::keSen($totalTagihan);

        if ($uang <= 0 || $total < 0) {
            throw new InvalidArgumentException('Nominal tidak boleh kosong atau negatif.');
        }

        if ($uang < $total) {
            throw new InvalidArgumentException('Uang diterima kurang dari total tagihan.');
        }

        return ($uang - $total) / 100;
    }

    private static function keSen(float|int|string $nilai): int
    {
        return (int) round(((float) $nilai) * 100);
    }
}
