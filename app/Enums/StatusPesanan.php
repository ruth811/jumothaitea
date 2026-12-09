<?php

namespace App\Enums;

/**
 * Status pesanan sesuai SRS v2.0 Subbab 3.2.
 * Urutan: menunggu pembayaran -> menunggu | dibatalkan; menunggu -> diproses | dibatalkan;
 * diproses -> selesai. Pembatalan oleh waiter hanya bila status masih "menunggu".
 */
enum StatusPesanan: string
{
    case MenungguPembayaran = 'menunggu pembayaran';
    case Menunggu = 'menunggu';
    case Diproses = 'diproses';
    case Selesai = 'selesai';
    case Dibatalkan = 'dibatalkan';

    /** Perpindahan status yang diizinkan dari status ini. */
    public function tujuanBoleh(): array
    {
        return match ($this) {
            self::MenungguPembayaran => [self::Menunggu, self::Dibatalkan],
            self::Menunggu => [self::Diproses, self::Dibatalkan],
            self::Diproses => [self::Selesai],
            self::Selesai, self::Dibatalkan => [],
        };
    }

    public function bolehBerubahKe(self $tujuan): bool
    {
        return in_array($tujuan, $this->tujuanBoleh(), true);
    }

    /** Teks yang dilihat staf. */
    public function label(): string
    {
        return match ($this) {
            self::MenungguPembayaran => 'Menunggu pembayaran',
            self::Menunggu => 'Menunggu',
            self::Diproses => 'Diproses',
            self::Selesai => 'Selesai',
            self::Dibatalkan => 'Dibatalkan',
        };
    }

    /** Teks yang dilihat pelanggan: "menunggu" tampil sebagai "Dalam antrean" (SRS 8.5). */
    public function labelPelanggan(): string
    {
        return $this === self::Menunggu ? 'Dalam antrean' : $this->label();
    }

    /** Kelas CSS lencana (badge) pada antarmuka. */
    public function kelasBadge(): string
    {
        return match ($this) {
            self::MenungguPembayaran, self::Menunggu => 'b-wait',
            self::Diproses => 'b-proc',
            self::Selesai => 'b-done',
            self::Dibatalkan => 'b-neu',
        };
    }
}
