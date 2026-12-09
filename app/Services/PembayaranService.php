<?php

namespace App\Services;

use App\Enums\JenisPesanan;
use App\Enums\MetodePembayaran;
use App\Enums\StatusPembayaran;
use App\Enums\StatusPesanan;
use App\Enums\SumberPesanan;
use App\Models\PembayaranModel;
use Config\Database;
use DomainException;
use InvalidArgumentException;

/**
 * Logika bisnis pembayaran yang dicatat Owner (UC12, UC13, SQ3).
 * Pembayaran QRIS otomatis lewat penyedia (UC14) dikerjakan pada Minggu 4.
 */
class PembayaranService
{
    /**
     * Mencatat pembayaran satu pesanan.
     *
     * Tunai: uang diterima wajib, kembalian dihitung sistem, status langsung lunas.
     * Transfer, QRIS, platform: lunas bila owner menyatakan dana sudah masuk, selain itu "belum dikonfirmasi".
     *
     * @throws DomainException|InvalidArgumentException bila melanggar aturan bisnis atau nominal tidak valid
     *
     * @return array baris pembayaran yang tersimpan
     */
    public function catat(
        int $idPesanan,
        int $idOwner,
        MetodePembayaran $metode,
        float|int|string|null $uangDiterima = null,
        bool $danaSudahMasuk = false,
    ): array {
        $db = Database::connect();
        $db->transBegin();
        try {
            // Kunci baris pesanan agar dua owner tidak mencatat pembayaran ganda.
            $pesanan = $db->query('SELECT * FROM pesanan WHERE id_pesanan = ? FOR UPDATE', [$idPesanan])->getRowArray();
            if ($pesanan === null) {
                throw new DomainException('Pesanan tidak ditemukan.');
            }

            if ($pesanan['sumber'] === SumberPesanan::Mandiri->value) {
                $hasil = $this->lunasiTunaiMandiri($db, $pesanan, $idOwner, $metode, $uangDiterima);
                $db->transCommit();

                return $hasil;
            }

            $this->pastikanBolehDibayar($db, $pesanan, $metode);

            $tagihan = (float) $pesanan['total'];
            $data = [
                'id_pesanan' => $idPesanan,
                'id_pengguna' => $idOwner,
                'metode' => $metode->value,
                'jumlah_tagihan' => $tagihan,
            ];

            if ($metode === MetodePembayaran::Tunai) {
                if ($uangDiterima === null || $uangDiterima === '') {
                    throw new InvalidArgumentException('Uang diterima wajib diisi untuk pembayaran tunai.');
                }
                $data['uang_diterima'] = (float) $uangDiterima;
                $data['kembalian'] = KembalianCalculator::hitung($uangDiterima, $tagihan);
                $lunas = true;
            } else {
                $lunas = $danaSudahMasuk;
            }

            $data['status'] = ($lunas ? StatusPembayaran::Lunas : StatusPembayaran::BelumDikonfirmasi)->value;
            if ($lunas) {
                $data['waktu_lunas'] = date('Y-m-d H:i:s');
            }

            $model = new PembayaranModel();
            $id = $model->insert($data);
            if ($id === false) {
                throw new DomainException('Gagal menyimpan pembayaran.');
            }

            if ($lunas) {
                $this->teruskanKeBarista($db, $pesanan);
            }

            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            throw $e;
        }

        return $model->find($id);
    }

    /** Owner mengonfirmasi transfer atau QRIS yang dananya sudah masuk (konfirmasiPembayaran()). */
    public function konfirmasi(int $idPembayaran, int $idOwner): void
    {
        $db = Database::connect();
        $db->transBegin();
        try {
            $bayar = $db->query('SELECT * FROM pembayaran WHERE id_pembayaran = ? FOR UPDATE', [$idPembayaran])->getRowArray();
            if ($bayar === null) {
                throw new DomainException('Pembayaran tidak ditemukan.');
            }
            if ($bayar['status'] === StatusPembayaran::Lunas->value) {
                throw new DomainException('Pembayaran ini sudah lunas.');
            }

            $db->table('pembayaran')->where('id_pembayaran', $idPembayaran)->update([
                'status' => StatusPembayaran::Lunas->value,
                'waktu_lunas' => date('Y-m-d H:i:s'),
                'id_pengguna' => $idOwner,
            ]);

            $pesanan = $db->query('SELECT * FROM pesanan WHERE id_pesanan = ? FOR UPDATE', [$bayar['id_pesanan']])->getRowArray();
            if ($pesanan['sumber'] === SumberPesanan::Mandiri->value) {
                throw new DomainException('Pembayaran pesanan mandiri tidak dikonfirmasi manual: QRIS lunas otomatis, tunai dicatat lewat form pembayaran.');
            }
            $this->teruskanKeBarista($db, $pesanan);

            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            throw $e;
        }
    }

    /**
     * Pesanan mandiri tunai: catatan pembayaran sudah dibuat saat pelanggan memesan (belum dikonfirmasi).
     * Owner mengisi uang diterima, sistem menghitung kembalian, lalu pesanan masuk antrean (SQ3, FR-20).
     */
    private function lunasiTunaiMandiri($db, array $pesanan, int $idOwner, MetodePembayaran $metode, float|int|string|null $uangDiterima): array
    {
        if ($pesanan['status'] === StatusPesanan::Dibatalkan->value) {
            throw new DomainException('Pesanan sudah dibatalkan, tidak dapat dibayar.');
        }
        $bayar = $db->query('SELECT * FROM pembayaran WHERE id_pesanan = ? FOR UPDATE', [$pesanan['id_pesanan']])->getRowArray();
        if ($bayar === null) {
            throw new DomainException('Catatan pembayaran pesanan mandiri tidak ditemukan.');
        }
        if ($bayar['status'] === StatusPembayaran::Lunas->value) {
            throw new DomainException('Pesanan ini sudah memiliki catatan pembayaran.');
        }
        if ($bayar['metode'] !== MetodePembayaran::Tunai->value || $metode !== MetodePembayaran::Tunai) {
            throw new DomainException('Pesanan mandiri QRIS lunas otomatis setelah dibayar; owner hanya mencatat pesanan mandiri tunai.');
        }
        if ($uangDiterima === null || $uangDiterima === '') {
            throw new InvalidArgumentException('Uang diterima wajib diisi untuk pembayaran tunai.');
        }
        $kembalian = KembalianCalculator::hitung($uangDiterima, (float) $bayar['jumlah_tagihan']);

        $db->table('pembayaran')->where('id_pembayaran', $bayar['id_pembayaran'])->update([
            'id_pengguna' => $idOwner,
            'uang_diterima' => (float) $uangDiterima,
            'kembalian' => $kembalian,
            'status' => StatusPembayaran::Lunas->value,
            'waktu_lunas' => date('Y-m-d H:i:s'),
        ]);
        $this->teruskanKeBarista($db, $pesanan);

        return $db->table('pembayaran')->where('id_pembayaran', $bayar['id_pembayaran'])->get()->getRowArray();
    }

    private function pastikanBolehDibayar($db, array $pesanan, MetodePembayaran $metode): void
    {
        if ($pesanan['status'] === StatusPesanan::Dibatalkan->value) {
            throw new DomainException('Pesanan sudah dibatalkan, tidak dapat dibayar.');
        }

        if ($db->table('pembayaran')->where('id_pesanan', $pesanan['id_pesanan'])->countAllResults() > 0) {
            throw new DomainException('Pesanan ini sudah memiliki catatan pembayaran.');
        }

        if ($metode === MetodePembayaran::Platform && $pesanan['jenis_pesanan'] !== JenisPesanan::Delivery->value) {
            throw new DomainException('Metode platform hanya untuk pesanan delivery.');
        }

        // Pesanan mandiri hanya tunai atau QRIS (kamus data PEMBAYARAN.metode).
        if ($pesanan['sumber'] === SumberPesanan::Mandiri->value
            && ! in_array($metode, [MetodePembayaran::Tunai, MetodePembayaran::Qris], true)) {
            throw new DomainException('Pesanan mandiri hanya dapat dibayar tunai atau QRIS.');
        }
    }

    /** Pesanan mandiri yang sudah lunas berpindah dari "menunggu pembayaran" ke "menunggu" (antrean barista). */
    private function teruskanKeBarista($db, array $pesanan): void
    {
        if ($pesanan['status'] === StatusPesanan::MenungguPembayaran->value) {
            $db->table('pesanan')
                ->where('id_pesanan', $pesanan['id_pesanan'])
                ->update(['status' => StatusPesanan::Menunggu->value]);
            (new StokService())->sinkronkanPesanan($db, (int) $pesanan['id_pesanan'], true, 'pesanan'); // masuk antrean: stok berkurang sesuai resep
        }
    }
}
