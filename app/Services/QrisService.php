<?php

namespace App\Services;

use App\Enums\MetodePembayaran;
use App\Enums\StatusPembayaran;
use App\Enums\StatusPesanan;
use App\Libraries\QrisSimulator;
use Config\Database;

/**
 * Pembayaran QRIS pesanan mandiri (UC14, FR-20, FR-21, NFR-08).
 * - Notifikasi hanya diterima bila tanda tangannya cocok.
 * - Satu pembayaran hanya diproses satu kali (notifikasi ulang diabaikan dengan aman).
 * - QRIS berlaku 5 menit; lewat batas, pesanan dibatalkan otomatis.
 */
class QrisService
{
    /** Hasil pemrosesan notifikasi: kode HTTP dan pesan. */
    public function terimaNotifikasi(string $isiMentah, ?string $tandaTangan): array
    {
        if ($tandaTangan === null || ! hash_equals(QrisSimulator::tandaTangan($isiMentah), $tandaTangan)) {
            return [401, 'Tanda tangan notifikasi tidak valid.'];
        }

        $data = json_decode($isiMentah, true);
        if (! is_array($data) || empty($data['id_transaksi']) || ! isset($data['jumlah'], $data['status'])) {
            return [400, 'Isi notifikasi tidak lengkap.'];
        }
        if ($data['status'] !== 'berhasil') {
            return [200, 'Status bukan berhasil, tidak ada perubahan.'];
        }

        $db = Database::connect();
        $db->transBegin();
        try {
            $bayar = $db->query('SELECT * FROM pembayaran WHERE id_transaksi_penyedia = ? FOR UPDATE', [$data['id_transaksi']])->getRowArray();
            if ($bayar === null || $bayar['metode'] !== MetodePembayaran::Qris->value) {
                $db->transRollback();

                return [404, 'Transaksi tidak dikenal.'];
            }
            if ($bayar['status'] === StatusPembayaran::Lunas->value) {
                $db->transRollback();

                return [200, 'Sudah diproses sebelumnya.'];
            }
            if ((int) round((float) $bayar['jumlah_tagihan']) !== (int) $data['jumlah']) {
                $db->transRollback();

                return [409, 'Jumlah pembayaran tidak sama dengan tagihan.'];
            }

            $pesanan = $db->query('SELECT * FROM pesanan WHERE id_pesanan = ? FOR UPDATE', [$bayar['id_pesanan']])->getRowArray();
            $lewat = $bayar['batas_waktu_qris'] !== null && strtotime($bayar['batas_waktu_qris']) < time();
            if ($pesanan['status'] !== StatusPesanan::MenungguPembayaran->value || $lewat) {
                if ($lewat && $pesanan['status'] === StatusPesanan::MenungguPembayaran->value) {
                    $db->table('pesanan')->where('id_pesanan', $pesanan['id_pesanan'])->update(['status' => StatusPesanan::Dibatalkan->value]);
                }
                $db->transCommit();

                return [409, 'QRIS sudah kedaluwarsa atau pesanan tidak menunggu pembayaran.'];
            }

            $db->table('pembayaran')->where('id_pembayaran', $bayar['id_pembayaran'])->update([
                'status' => StatusPembayaran::Lunas->value,
                'waktu_lunas' => date('Y-m-d H:i:s'),
            ]);
            $db->table('pesanan')->where('id_pesanan', $pesanan['id_pesanan'])->update(['status' => StatusPesanan::Menunggu->value]);
            (new StokService())->sinkronkanPesanan($db, (int) $pesanan['id_pesanan'], true, 'pesanan'); // QRIS lunas: stok berkurang sesuai resep
            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            throw $e;
        }

        return [200, 'Pembayaran lunas.'];
    }

    /**
     * Membatalkan pesanan mandiri QRIS yang melewati batas waktu (FR-20).
     * Dipanggil perintah spark terjadwal dan setiap kali halaman bayar/status dibuka.
     *
     * @return int jumlah pesanan yang dibatalkan
     */
    public function batalkanKedaluwarsa(?int $idPesanan = null): int
    {
        $db = Database::connect();
        $sql = "UPDATE pesanan SET status = 'dibatalkan'
                WHERE status = 'menunggu pembayaran'
                  AND id_pesanan IN (SELECT id_pesanan FROM pembayaran
                                     WHERE metode = 'QRIS' AND status = 'belum dikonfirmasi' AND batas_waktu_qris < ?)";
        $param = [date('Y-m-d H:i:s')];
        if ($idPesanan !== null) {
            $sql .= ' AND id_pesanan = ?';
            $param[] = $idPesanan;
        }
        $db->query($sql, $param);

        return $db->affectedRows();
    }
}
