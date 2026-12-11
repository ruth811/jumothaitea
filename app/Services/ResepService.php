<?php

namespace App\Services;

use Config\Database;
use DomainException;

/**
 * Resep menu: bahan baku dan takaran per 1 porsi, ditambah kemasan bawa pulang
 * (cup, tutup, pipet, sedotan, box, sendok) yang hanya dipakai pesanan takeaway dan delivery.
 * Disimpan sebagai satu kesatuan (ganti seluruh baris).
 */
class ResepService
{
    /**
     * @param array<int,mixed> $idBahan        daftar id_bahan resep dari form
     * @param array<int,mixed> $takaran        takaran per porsi, sejajar dengan $idBahan
     * @param array<int,mixed> $idKemasan      daftar id_bahan kemasan bawa pulang
     * @param array<int,mixed> $takaranKemasan jumlah kemasan per porsi, sejajar dengan $idKemasan
     *
     * @return int jumlah baris (bahan + kemasan) yang tersimpan
     */
    public function simpan(int $idMenu, array $idBahan, array $takaran, array $idKemasan = [], array $takaranKemasan = []): int
    {
        $bahan = $this->baca($idBahan, $takaran);
        $kemasan = $this->baca($idKemasan, $takaranKemasan);
        if (array_intersect_key($bahan, $kemasan) !== []) {
            throw new DomainException('Barang yang sama tidak boleh ada di bahan resep dan di kemasan sekaligus.');
        }

        $semua = array_keys($bahan + $kemasan);
        $db = Database::connect();
        if ($semua !== [] && $db->table('bahan_baku')->whereIn('id_bahan', $semua)->countAllResults() !== count($semua)) {
            throw new DomainException('Ada bahan yang tidak ditemukan.');
        }

        $db->transBegin();
        try {
            $db->table('resep_menu')->where('id_menu', $idMenu)->delete();
            foreach ([[$bahan, false], [$kemasan, true]] as [$daftar, $bawa]) {
                foreach ($daftar as $id => $t) {
                    $db->table('resep_menu')->insert(['id_menu' => $idMenu, 'id_bahan' => $id, 'takaran' => $t, 'untuk_bawa' => $bawa]);
                }
            }
            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            throw $e;
        }

        return count($semua);
    }

    /**
     * Kemasan per pesanan bawa pulang (mis. Kantong plastik 1), berlaku untuk semua menu.
     *
     * @return int jumlah baris tersimpan
     */
    public function simpanKemasanPesanan(array $idBahan, array $jumlah): int
    {
        $baris = $this->baca($idBahan, $jumlah);
        $db = Database::connect();
        if ($baris !== [] && $db->table('bahan_baku')->whereIn('id_bahan', array_keys($baris))->countAllResults() !== count($baris)) {
            throw new DomainException('Ada bahan yang tidak ditemukan.');
        }
        $db->transBegin();
        try {
            $db->table('kemasan_pesanan')->emptyTable();
            foreach ($baris as $id => $j) {
                $db->table('kemasan_pesanan')->insert(['id_bahan' => $id, 'jumlah' => $j]);
            }
            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            throw $e;
        }

        return count($baris);
    }

    /** @return array<int,float> peta id_bahan => takaran; baris kosong diabaikan */
    public function baca(array $idBahan, array $takaran): array
    {
        $baris = [];
        foreach ($idBahan as $i => $b) {
            $b = trim((string) $b);
            $t = str_replace(',', '.', trim((string) ($takaran[$i] ?? '')));
            if ($b === '' && $t === '') {
                continue;
            }
            if ($b === '' || ! ctype_digit($b)) {
                throw new DomainException('Pilih bahan pada setiap baris yang diisi.');
            }
            if ($t === '' || ! is_numeric($t)) {
                throw new DomainException('Takaran harus berupa angka.');
            }
            $t = round((float) $t, 3);
            if ($t <= 0 || $t > 99999) {
                throw new DomainException('Takaran harus lebih dari 0 dan paling banyak 99.999.');
            }
            if (isset($baris[(int) $b])) {
                throw new DomainException('Bahan yang sama tidak boleh dipilih dua kali. Gabungkan takarannya.');
            }
            $baris[(int) $b] = $t;
        }

        return $baris;
    }
}
