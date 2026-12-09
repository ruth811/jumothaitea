<?php

namespace App\Services;

use Config\Database;

/**
 * Laporan penjualan (FR-17) dan keuangan (FR-18).
 * Penjualan dan pemasukan dihitung dari pembayaran LUNAS menurut waktu lunasnya;
 * pengeluaran menurut tanggal pengeluaran; keuntungan = pemasukan - pengeluaran.
 */
class LaporanService
{
    /** @param string $awal 'Y-m-d' (termasuk) @param string $akhir 'Y-m-d' (tidak termasuk) */
    public function ringkasan(string $awal, string $akhir): array
    {
        $db = Database::connect();
        $a = $awal . ' 00:00:00';
        $b = $akhir . ' 00:00:00';

        $bayar = $db->query("SELECT COALESCE(SUM(jumlah_tagihan),0) AS total, COUNT(*) AS n
                             FROM pembayaran WHERE status = 'lunas' AND waktu_lunas >= ? AND waktu_lunas < ?", [$a, $b])->getRowArray();
        $keluar = $db->query('SELECT COALESCE(SUM(nominal),0) AS total, COUNT(*) AS n
                              FROM pengeluaran WHERE tanggal >= ? AND tanggal < ?', [$awal, $akhir])->getRowArray();

        $menu = $db->query("SELECT m.nama_menu, SUM(d.jumlah) AS terjual, SUM(d.subtotal) AS pemasukan
                            FROM detail_pesanan d
                            JOIN menu m ON m.id_menu = d.id_menu
                            JOIN pembayaran b ON b.id_pesanan = d.id_pesanan
                            WHERE b.status = 'lunas' AND b.waktu_lunas >= ? AND b.waktu_lunas < ?
                            GROUP BY m.nama_menu ORDER BY terjual DESC, pemasukan DESC, m.nama_menu LIMIT 10", [$a, $b])->getResultArray();

        $metode = $db->query("SELECT metode, COUNT(*) AS n, SUM(jumlah_tagihan) AS total
                              FROM pembayaran WHERE status = 'lunas' AND waktu_lunas >= ? AND waktu_lunas < ?
                              GROUP BY metode ORDER BY total DESC", [$a, $b])->getResultArray();

        $perHariMasuk = $db->query("SELECT CAST(waktu_lunas AS DATE) AS hari, SUM(jumlah_tagihan) AS total
                                    FROM pembayaran WHERE status = 'lunas' AND waktu_lunas >= ? AND waktu_lunas < ?
                                    GROUP BY hari", [$a, $b])->getResultArray();
        $perHariKeluar = $db->query('SELECT tanggal AS hari, SUM(nominal) AS total FROM pengeluaran
                                     WHERE tanggal >= ? AND tanggal < ? GROUP BY tanggal', [$awal, $akhir])->getResultArray();
        $perHari = [];
        for ($t = strtotime($awal); $t < strtotime($akhir); $t += 86400) {
            $perHari[date('Y-m-d', $t)] = ['masuk' => 0.0, 'keluar' => 0.0];
        }
        foreach ($perHariMasuk as $r) {
            $perHari[$r['hari']]['masuk'] = (float) $r['total'];
        }
        foreach ($perHariKeluar as $r) {
            $perHari[$r['hari']]['keluar'] = (float) $r['total'];
        }

        $pemasukan = (float) $bayar['total'];
        $pengeluaran = (float) $keluar['total'];

        return [
            'pemasukan' => $pemasukan,
            'jumlah_transaksi' => (int) $bayar['n'],
            'pengeluaran' => $pengeluaran,
            'jumlah_pengeluaran' => (int) $keluar['n'],
            'keuntungan' => round($pemasukan - $pengeluaran, 2),
            'menu_terlaris' => $menu,
            'metode' => $metode,
            'per_hari' => $perHari,
        ];
    }

    /** Pemasukan lunas per hari untuk n hari terakhir (grafik dashboard). */
    public function pemasukanHarian(int $hari = 7): array
    {
        $awal = date('Y-m-d', strtotime('-' . ($hari - 1) . ' days'));
        $akhir = date('Y-m-d', strtotime('+1 day'));

        return array_map(static fn ($r) => $r['masuk'], $this->ringkasan($awal, $akhir)['per_hari']);
    }
}
