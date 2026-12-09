<?php

namespace App\Services;

use App\Enums\KategoriPengeluaran;
use Config\Database;
use DomainException;

/**
 * Pengeluaran dan modal (FR-16, UC18). Pembelian bahan baku dicatat sebagai pengeluaran
 * kategori "bahan baku" sekaligus menambah stok bahan (FR-14), dalam satu transaksi.
 */
class PengeluaranService
{
    public function catat(int $idOwner, string $tanggal, KategoriPengeluaran $kategori, ?string $keterangan, float $nominal, ?int $idBahan = null, ?float $jumlahBahan = null): int
    {
        $db = Database::connect();
        $db->transBegin();
        try {
            $db->table('pengeluaran')->insert([
                'id_pengguna' => $idOwner,
                'tanggal' => $tanggal,
                'kategori' => $kategori->value,
                'keterangan' => $keterangan,
                'nominal' => $nominal,
            ]);
            $id = (int) $db->insertID();

            if ($kategori === KategoriPengeluaran::BahanBaku) {
                $bahan = $db->query('SELECT * FROM bahan_baku WHERE id_bahan = ? FOR UPDATE', [$idBahan])->getRowArray();
                if ($bahan === null) {
                    throw new DomainException('Bahan baku tidak ditemukan.');
                }
                $db->table('pembelian_bahan')->insert(['id_pengeluaran' => $id, 'id_bahan' => $idBahan, 'jumlah' => $jumlahBahan]);
                (new StokService())->ubah($db, (int) $idBahan, (float) $jumlahBahan, 'pembelian', null, $keterangan);
            }
            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            throw $e;
        }

        return $id;
    }
}
