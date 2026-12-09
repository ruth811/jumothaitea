<?php

namespace App\Services;

use Config\Database;
use DomainException;

/** Resep menu: bahan baku dan takaran per 1 porsi. Disimpan sebagai satu kesatuan (ganti seluruh baris). */
class ResepService
{
    /**
     * @param array<int,mixed> $idBahan daftar id_bahan dari form
     * @param array<int,mixed> $takaran takaran per porsi, sejajar dengan $idBahan
     *
     * @return int jumlah bahan yang tersimpan
     */
    public function simpan(int $idMenu, array $idBahan, array $takaran): int
    {
        $baris = [];
        foreach ($idBahan as $i => $b) {
            $b = trim((string) $b);
            $t = str_replace(',', '.', trim((string) ($takaran[$i] ?? '')));
            if ($b === '' && $t === '') {
                continue; // baris kosong diabaikan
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

        $db = Database::connect();
        if ($baris !== [] && $db->table('bahan_baku')->whereIn('id_bahan', array_keys($baris))->countAllResults() !== count($baris)) {
            throw new DomainException('Ada bahan yang tidak ditemukan.');
        }

        $db->transBegin();
        try {
            $db->table('resep_menu')->where('id_menu', $idMenu)->delete();
            foreach ($baris as $id => $t) {
                $db->table('resep_menu')->insert(['id_menu' => $idMenu, 'id_bahan' => $id, 'takaran' => $t]);
            }
            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            throw $e;
        }

        return count($baris);
    }
}
