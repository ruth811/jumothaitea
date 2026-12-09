<?php

namespace App\Services;

/**
 * Membuat kode pesanan: nomor urut + tanda hubung + 3 karakter acak, contoh A017-K4M
 * (kamus data PESANAN.kode_pesanan, NFR-03).
 *
 * Huruf yang mudah tertukar (I, O) dan angka 0 serta 1 tidak dipakai pada bagian acak.
 */
final class KodePesananGenerator
{
    public const ALFABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public static function format(int $urutan, string $acak): string
    {
        return sprintf('A%03d-%s', $urutan, $acak);
    }

    /** @param callable(int):int|null $rng fungsi pengacak (min, max) -> int; bawaan random_int. */
    public static function acak(int $panjang = 3, ?callable $rng = null): string
    {
        $rng ??= static fn (int $min, int $max): int => random_int($min, $max);
        $hasil = '';
        $maks = strlen(self::ALFABET) - 1;

        for ($i = 0; $i < $panjang; $i++) {
            $hasil .= self::ALFABET[$rng(0, $maks)];
        }

        return $hasil;
    }

    public static function buat(int $urutan, ?callable $rng = null): string
    {
        return self::format($urutan, self::acak(3, $rng));
    }
}
