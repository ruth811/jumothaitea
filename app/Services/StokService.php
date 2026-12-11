<?php

namespace App\Services;

/**
 * Perubahan stok bahan baku beserta riwayatnya (tabel mutasi_stok).
 *
 * Pengurangan otomatis dari pesanan memakai resep menu (tabel resep_menu):
 * kebutuhan bahan = jumlah porsi x takaran per porsi.
 * Baris resep kemasan (untuk_bawa = TRUE: cup, tutup, pipet, box, sendok) hanya dihitung untuk pesanan
 * takeaway dan delivery. Kemasan per pesanan (tabel kemasan_pesanan, mis. 1 kantong plastik) dihitung sekali
 * per pesanan takeaway/delivery, berapa pun jumlah itemnya. Bila jenis pesanan diubah (mis. dine-in menjadi takeaway), selisih kemasannya ikut disesuaikan.
 * Bila stok tidak cukup, pesanan tetap diterima dan stok dapat menjadi nol atau minus (peringatan di halaman stok owner).
 */
class StokService
{
    /**
     * Mengubah stok satu bahan dan mencatat riwayatnya. $delta positif menambah, negatif mengurangi.
     *
     * @return float stok setelah perubahan
     */
    public function ubah($db, int $idBahan, float $delta, string $jenis, ?int $idPesanan = null, ?string $keterangan = null): float
    {
        $baris = $db->query('UPDATE bahan_baku SET stok = stok + ? WHERE id_bahan = ? RETURNING stok', [$delta, $idBahan])->getRowArray();
        if ($baris === null) {
            throw new \DomainException('Bahan baku tidak ditemukan.');
        }
        $db->table('mutasi_stok')->insert([
            'id_bahan' => $idBahan,
            'id_pesanan' => $idPesanan,
            'jenis' => $jenis,
            'jumlah' => $delta,
            'stok_setelah' => $baris['stok'],
            'keterangan' => $keterangan,
            'waktu' => date('Y-m-d H:i:s'),
        ]);

        return (float) $baris['stok'];
    }

    /**
     * Menyamakan stok yang terpakai pesanan dengan kebutuhan resepnya. Aman dipanggil berulang (idempoten):
     * hanya selisihnya yang diubah, sehingga pesanan tidak pernah memotong stok dua kali.
     *
     * @param bool   $dipakai true = pesanan aktif (stok terpakai sesuai resep), false = dibatalkan (stok dikembalikan semua)
     * @param string $jenis   'pesanan', 'pembatalan', atau 'ubah pesanan' (label di riwayat)
     *
     * @return array<int,array{nama:string,stok:float}> bahan yang stoknya menjadi nol atau minus akibat pengurangan ini
     */
    public function sinkronkanPesanan($db, int $idPesanan, bool $dipakai, string $jenis): array
    {
        $butuh = [];
        if ($dipakai) {
            // Resep per porsi + kemasan per pesanan (kantong plastik: sekali per pesanan bawa pulang).
            $baris = $db->query("SELECT id_bahan, SUM(butuh) AS butuh FROM (
                    SELECT r.id_bahan, r.takaran * d.jumlah AS butuh
                    FROM detail_pesanan d
                    JOIN resep_menu r ON r.id_menu = d.id_menu
                    JOIN pesanan p ON p.id_pesanan = d.id_pesanan
                    WHERE d.id_pesanan = ? AND (r.untuk_bawa = FALSE OR p.jenis_pesanan IN ('takeaway', 'delivery'))
                    UNION ALL
                    SELECT k.id_bahan, k.jumlah
                    FROM kemasan_pesanan k JOIN pesanan p ON p.id_pesanan = ?
                    WHERE p.jenis_pesanan IN ('takeaway', 'delivery')
                      AND EXISTS (SELECT 1 FROM detail_pesanan d WHERE d.id_pesanan = p.id_pesanan)
                ) x GROUP BY id_bahan", [$idPesanan, $idPesanan])->getResultArray();
            foreach ($baris as $b) {
                $butuh[(int) $b['id_bahan']] = (int) round((float) $b['butuh'] * 1000);
            }
        }

        $terpakai = [];
        foreach ($db->query('SELECT id_bahan, -SUM(jumlah) AS dipakai FROM mutasi_stok WHERE id_pesanan = ? GROUP BY id_bahan', [$idPesanan])->getResultArray() as $b) {
            $terpakai[(int) $b['id_bahan']] = (int) round((float) $b['dipakai'] * 1000);
        }

        $idBahan = array_unique(array_merge(array_keys($butuh), array_keys($terpakai)));
        sort($idBahan); // urutan tetap agar dua transaksi bersamaan tidak saling mengunci
        $kurang = [];
        foreach ($idBahan as $id) {
            $selisih = ($butuh[$id] ?? 0) - ($terpakai[$id] ?? 0); // dalam seperseribu satuan
            if ($selisih === 0) {
                continue;
            }
            $stok = $this->ubah($db, $id, -$selisih / 1000, $jenis, $idPesanan);
            if ($selisih > 0 && $stok <= 0) {
                $nama = $db->table('bahan_baku')->select('nama_bahan')->where('id_bahan', $id)->get()->getRowArray()['nama_bahan'];
                $kurang[] = ['nama' => $nama, 'stok' => $stok];
            }
        }

        return $kurang;
    }
}
