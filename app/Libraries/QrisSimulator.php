<?php

namespace App\Libraries;

/**
 * Penyedia QRIS tiruan untuk pengembangan dan demo (mode uji, SRS NFR-08).
 *
 * Meniru perilaku penyedia QRIS sungguhan: membuat tagihan berbatas waktu, lalu mengirim
 * notifikasi (webhook) bertanda tangan HMAC-SHA256 ketika pembayaran berhasil.
 * Untuk penyedia sungguhan (mis. Midtrans), cukup ganti kelas ini; QrisService tidak berubah.
 */
class QrisSimulator
{
    public const BATAS_MENIT = 5;

    public static function kunci(): string
    {
        return (string) env('qris.kunciRahasia', 'jumothaitea-kunci-uji-ganti-sebelum-produksi');
    }

    /** @return array{id_transaksi: string, batas_waktu: string, isi_qr: string} */
    public static function buatTagihan(string $kodePesanan, float $jumlah): array
    {
        $id = 'SIMQ-' . strtoupper(bin2hex(random_bytes(8)));

        return [
            'id_transaksi' => $id,
            'batas_waktu' => date('Y-m-d H:i:s', time() + self::BATAS_MENIT * 60),
            'isi_qr' => sprintf('SIMQRIS|JUMOTHAITEA|%s|%s|%d', $id, $kodePesanan, (int) round($jumlah)),
        ];
    }

    public static function tandaTangan(string $isiMentah): string
    {
        return hash_hmac('sha256', $isiMentah, self::kunci());
    }

    /** Isi notifikasi "pembayaran berhasil" beserta tanda tangannya, persis seperti dikirim penyedia. */
    public static function notifikasiBerhasil(string $idTransaksi, string $kodePesanan, float $jumlah): array
    {
        $isi = json_encode([
            'id_transaksi' => $idTransaksi,
            'kode_pesanan' => $kodePesanan,
            'jumlah' => (int) round($jumlah),
            'status' => 'berhasil',
            'waktu' => date('c'),
        ], JSON_UNESCAPED_SLASHES);

        return ['isi' => $isi, 'tanda_tangan' => self::tandaTangan($isi)];
    }

    /**
     * Gambar QR tiruan (SVG) yang tetap untuk satu id transaksi. Bukan QR yang bisa dipindai:
     * pada mode uji pembayaran dipicu tombol "Mode uji", bukan aplikasi bank.
     */
    public static function svg(string $isi, int $ukuran = 220): string
    {
        $n = 25;
        $sel = $ukuran / ($n + 2);
        $acak = hash('sha256', $isi, true);
        $bit = static function (int $i) use ($acak): bool {
            $b = ord($acak[intdiv($i, 8) % 32]) ^ (($i * 131) & 0xFF);

            return (($b >> ($i % 8)) & 1) === 1;
        };
        $kotak = '';
        $dalamPola = static fn (int $x, int $y): bool => ($x < 8 && $y < 8) || ($x >= $n - 8 && $y < 8) || ($x < 8 && $y >= $n - 8);
        for ($y = 0; $y < $n; $y++) {
            for ($x = 0; $x < $n; $x++) {
                if ($dalamPola($x, $y) || ! $bit($y * $n + $x)) {
                    continue;
                }
                $kotak .= sprintf('<rect x="%.2f" y="%.2f" width="%.2f" height="%.2f"/>', ($x + 1) * $sel, ($y + 1) * $sel, $sel, $sel);
            }
        }
        foreach ([[0, 0], [$n - 7, 0], [0, $n - 7]] as [$px, $py]) {
            $x0 = ($px + 1) * $sel;
            $y0 = ($py + 1) * $sel;
            $kotak .= sprintf('<rect x="%.2f" y="%.2f" width="%.2f" height="%.2f"/>', $x0, $y0, 7 * $sel, 7 * $sel);
            $kotak .= sprintf('<rect x="%.2f" y="%.2f" width="%.2f" height="%.2f" fill="#fff"/>', $x0 + $sel, $y0 + $sel, 5 * $sel, 5 * $sel);
            $kotak .= sprintf('<rect x="%.2f" y="%.2f" width="%.2f" height="%.2f"/>', $x0 + 2 * $sel, $y0 + 2 * $sel, 3 * $sel, 3 * $sel);
        }

        return sprintf('<svg xmlns="http://www.w3.org/2000/svg" width="%1$d" height="%1$d" viewBox="0 0 %1$d %1$d" role="img" aria-label="Kode QRIS (simulasi)"><rect width="100%%" height="100%%" fill="#fff"/><g fill="#241B15">%2$s</g></svg>', $ukuran, $kotak);
    }
}
