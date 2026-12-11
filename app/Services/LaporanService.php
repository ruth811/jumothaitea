<?php

namespace App\Services;

use Config\Database;

/**
 * Laporan penjualan (FR-17) dan keuangan (FR-18).
 * Penjualan dan pemasukan dihitung dari pembayaran LUNAS menurut waktu lunasnya;
 * pengeluaran menurut tanggal pengeluaran; keuntungan = pemasukan - pengeluaran.
 * Pemakaian bahan dan kemasan diambil dari riwayat stok (mutasi_stok) karena pesanan pemakaian.
 */
class LaporanService
{
    /** @param string $awal 'Y-m-d' (termasuk) @param string $akhir 'Y-m-d' (tidak termasuk) */
    public function ringkasan(string $awal, string $akhir): array
    {
        $db = Database::connect();
        $a = $awal . ' 00:00:00';
        $b = $akhir . ' 00:00:00';
        $lunas = "b.status = 'lunas' AND b.waktu_lunas >= ? AND b.waktu_lunas < ?";

        $bayar = $db->query("SELECT COALESCE(SUM(jumlah_tagihan),0) AS total, COUNT(*) AS n
                             FROM pembayaran b WHERE {$lunas}", [$a, $b])->getRowArray();
        $keluar = $db->query('SELECT COALESCE(SUM(nominal),0) AS total, COUNT(*) AS n
                              FROM pengeluaran WHERE tanggal >= ? AND tanggal < ?', [$awal, $akhir])->getRowArray();
        $keluarKategori = $db->query('SELECT kategori, COUNT(*) AS n, SUM(nominal) AS total FROM pengeluaran
                                      WHERE tanggal >= ? AND tanggal < ? GROUP BY kategori ORDER BY total DESC', [$awal, $akhir])->getResultArray();

        // Semua menu yang terjual (bukan hanya 10 teratas) beserta kategorinya.
        $menu = $db->query("SELECT m.nama_menu, k.nama_kategori, SUM(d.jumlah) AS terjual, SUM(d.subtotal) AS pemasukan
                            FROM detail_pesanan d
                            JOIN menu m ON m.id_menu = d.id_menu
                            JOIN kategori_menu k ON k.id_kategori = m.id_kategori
                            JOIN pembayaran b ON b.id_pesanan = d.id_pesanan
                            WHERE {$lunas}
                            GROUP BY m.nama_menu, k.nama_kategori ORDER BY terjual DESC, pemasukan DESC, m.nama_menu", [$a, $b])->getResultArray();

        $kategori = [];
        foreach ($menu as $m) {
            $k = $m['nama_kategori'];
            $kategori[$k] ??= ['nama_kategori' => $k, 'terjual' => 0, 'pemasukan' => 0.0];
            $kategori[$k]['terjual'] += (int) $m['terjual'];
            $kategori[$k]['pemasukan'] += (float) $m['pemasukan'];
        }
        usort($kategori, static fn ($x, $y) => $y['pemasukan'] <=> $x['pemasukan']);

        $metode = $db->query("SELECT metode, COUNT(*) AS n, SUM(jumlah_tagihan) AS total
                              FROM pembayaran b WHERE {$lunas}
                              GROUP BY metode ORDER BY total DESC", [$a, $b])->getResultArray();

        $jenis = $db->query("SELECT p.jenis_pesanan, COUNT(*) AS n, SUM(b.jumlah_tagihan) AS total
                             FROM pembayaran b JOIN pesanan p ON p.id_pesanan = b.id_pesanan
                             WHERE {$lunas} GROUP BY p.jenis_pesanan ORDER BY total DESC", [$a, $b])->getResultArray();

        $batal = (int) $db->query("SELECT COUNT(*) AS n FROM pesanan WHERE status = 'dibatalkan' AND waktu_dibuat >= ? AND waktu_dibuat < ?", [$a, $b])->getRow()->n;

        $perJam = array_fill(0, 24, ['n' => 0, 'masuk' => 0.0]);
        foreach ($db->query("SELECT EXTRACT(HOUR FROM b.waktu_lunas)::int AS jam, COUNT(*) AS n, SUM(b.jumlah_tagihan) AS total
                             FROM pembayaran b WHERE {$lunas} GROUP BY jam", [$a, $b])->getResultArray() as $r) {
            $perJam[(int) $r['jam']] = ['n' => (int) $r['n'], 'masuk' => (float) $r['total']];
        }

        $perHariMasuk = $db->query("SELECT CAST(waktu_lunas AS DATE) AS hari, COUNT(*) AS n, SUM(jumlah_tagihan) AS total
                                    FROM pembayaran b WHERE {$lunas}
                                    GROUP BY hari", [$a, $b])->getResultArray();
        $perHariKeluar = $db->query('SELECT tanggal AS hari, SUM(nominal) AS total FROM pengeluaran
                                     WHERE tanggal >= ? AND tanggal < ? GROUP BY tanggal', [$awal, $akhir])->getResultArray();
        $perHari = [];
        for ($t = strtotime($awal); $t < strtotime($akhir); $t += 86400) {
            $perHari[date('Y-m-d', $t)] = ['masuk' => 0.0, 'keluar' => 0.0, 'n' => 0];
        }
        foreach ($perHariMasuk as $r) {
            $perHari[$r['hari']]['masuk'] = (float) $r['total'];
            $perHari[$r['hari']]['n'] = (int) $r['n'];
        }
        foreach ($perHariKeluar as $r) {
            $perHari[$r['hari']]['keluar'] = (float) $r['total'];
        }

        $pemasukan = (float) $bayar['total'];
        $pengeluaran = (float) $keluar['total'];
        $n = (int) $bayar['n'];

        return [
            'pemasukan' => $pemasukan,
            'jumlah_transaksi' => $n,
            'rata_rata' => $n > 0 ? round($pemasukan / $n) : 0,
            'item_terjual' => array_sum(array_map(static fn ($m) => (int) $m['terjual'], $menu)),
            'pesanan_batal' => $batal,
            'pengeluaran' => $pengeluaran,
            'jumlah_pengeluaran' => (int) $keluar['n'],
            'pengeluaran_kategori' => $keluarKategori,
            'keuntungan' => round($pemasukan - $pengeluaran, 2),
            'menu_terlaris' => $menu,
            'kategori' => $kategori,
            'metode' => $metode,
            'jenis' => $jenis,
            'per_jam' => $perJam,
            'per_hari' => $perHari,
            'pemakaian' => $this->pemakaian($a, $b),
        ];
    }

    /**
     * Pemakaian bahan resep dan kemasan bawa pulang karena pesanan pada periode ini (bersih: dipakai dikurangi dikembalikan).
     *
     * @return array{bahan: list<array>, kemasan: list<array>}
     */
    public function pemakaian(string $a, string $b): array
    {
        $db = Database::connect();
        $baris = $db->query("SELECT bb.nama_bahan, bb.satuan, bb.stok, bb.batas_minimum, -SUM(ms.jumlah) AS terpakai,
                                    (EXISTS (SELECT 1 FROM resep_menu r WHERE r.id_bahan = bb.id_bahan AND r.untuk_bawa)
                                     OR EXISTS (SELECT 1 FROM kemasan_pesanan k WHERE k.id_bahan = bb.id_bahan)) AS kemasan
                             FROM mutasi_stok ms JOIN bahan_baku bb ON bb.id_bahan = ms.id_bahan
                             WHERE ms.jenis IN ('pesanan', 'ubah pesanan', 'pembatalan') AND ms.waktu >= ? AND ms.waktu < ?
                             GROUP BY bb.id_bahan, bb.nama_bahan, bb.satuan, bb.stok, bb.batas_minimum
                             HAVING SUM(ms.jumlah) < 0
                             ORDER BY bb.nama_bahan", [$a, $b])->getResultArray();
        $hasil = ['bahan' => [], 'kemasan' => []];
        foreach ($baris as $r) {
            $kemasan = $r['kemasan'] === true || $r['kemasan'] === 't';
            $hasil[$kemasan ? 'kemasan' : 'bahan'][] = $r;
        }

        return $hasil;
    }

    /**
     * Daftar transaksi lunas pada periode, dengan saringan dan halaman.
     *
     * @param array{jenis?: string, metode?: string, cari?: string} $saring
     *
     * @return array{baris: list<array>, total: int, jumlah: float, halaman: int, per_halaman: int, jumlah_halaman: int}
     */
    public function transaksi(string $awal, string $akhir, array $saring = [], int $halaman = 1, int $perHalaman = 20): array
    {
        $db = Database::connect();
        $where = ["b.status = 'lunas'", 'b.waktu_lunas >= ?', 'b.waktu_lunas < ?'];
        $param = [$awal . ' 00:00:00', $akhir . ' 00:00:00'];
        if (in_array($saring['jenis'] ?? '', ['dine-in', 'takeaway', 'delivery'], true)) {
            $where[] = 'p.jenis_pesanan = ?';
            $param[] = $saring['jenis'];
        }
        if (in_array($saring['metode'] ?? '', ['tunai', 'transfer', 'QRIS', 'platform'], true)) {
            $where[] = 'b.metode = ?';
            $param[] = $saring['metode'];
        }
        $cari = strtoupper(trim((string) ($saring['cari'] ?? '')));
        if ($cari !== '') {
            $where[] = 'p.kode_pesanan LIKE ?';
            $param[] = '%' . $db->escapeLikeString(mb_substr($cari, 0, 12)) . '%';
        }
        $sql = ' FROM pembayaran b JOIN pesanan p ON p.id_pesanan = b.id_pesanan WHERE ' . implode(' AND ', $where);

        $jml = $db->query('SELECT COUNT(*) AS n, COALESCE(SUM(b.jumlah_tagihan),0) AS total' . $sql, $param)->getRowArray();
        $total = (int) $jml['n'];
        $perHalaman = max(1, $perHalaman);
        $jumlahHalaman = max(1, (int) ceil($total / $perHalaman));
        $halaman = min(max(1, $halaman), $jumlahHalaman);

        $baris = $db->query('SELECT p.id_pesanan, p.kode_pesanan, p.jenis_pesanan, p.nomor_meja, p.platform, b.metode, b.jumlah_tagihan, b.waktu_lunas,
                (SELECT SUM(d.jumlah) FROM detail_pesanan d WHERE d.id_pesanan = p.id_pesanan) AS jumlah_item,
                (SELECT STRING_AGG(d.jumlah || \'× \' || m.nama_menu, \', \' ORDER BY d.id_detail) FROM detail_pesanan d JOIN menu m ON m.id_menu = d.id_menu WHERE d.id_pesanan = p.id_pesanan) AS rincian'
            . $sql . ' ORDER BY b.waktu_lunas DESC, p.id_pesanan DESC LIMIT ' . $perHalaman . ' OFFSET ' . (($halaman - 1) * $perHalaman), $param)->getResultArray();

        return [
            'baris' => $baris,
            'total' => $total,
            'jumlah' => (float) $jml['total'],
            'halaman' => $halaman,
            'per_halaman' => $perHalaman,
            'jumlah_halaman' => $jumlahHalaman,
        ];
    }

    /** Rincian item terjual (satu baris per menu per pesanan lunas), untuk lembar Excel "Detail Item". */
    public function detailItem(string $awal, string $akhir): array
    {
        return Database::connect()->query("SELECT p.kode_pesanan, p.jenis_pesanan, b.waktu_lunas, m.nama_menu, k.nama_kategori, d.jumlah, d.harga_satuan, d.subtotal
            FROM detail_pesanan d
            JOIN pesanan p ON p.id_pesanan = d.id_pesanan
            JOIN pembayaran b ON b.id_pesanan = p.id_pesanan
            JOIN menu m ON m.id_menu = d.id_menu
            JOIN kategori_menu k ON k.id_kategori = m.id_kategori
            WHERE b.status = 'lunas' AND b.waktu_lunas >= ? AND b.waktu_lunas < ?
            ORDER BY b.waktu_lunas, p.id_pesanan, d.id_detail", [$awal . ' 00:00:00', $akhir . ' 00:00:00'])->getResultArray();
    }

    /** Daftar pengeluaran pada periode (tanggal termasuk awal, tidak termasuk akhir). */
    public function daftarPengeluaran(string $awal, string $akhir): array
    {
        return Database::connect()->query('SELECT tanggal, kategori, keterangan, nominal FROM pengeluaran
            WHERE tanggal >= ? AND tanggal < ? ORDER BY tanggal, id_pengeluaran', [$awal, $akhir])->getResultArray();
    }

    /** Pemasukan lunas per hari untuk n hari terakhir (grafik dashboard). */
    public function pemasukanHarian(int $hari = 7): array
    {
        $awal = date('Y-m-d', strtotime('-' . ($hari - 1) . ' days'));
        $akhir = date('Y-m-d', strtotime('+1 day'));

        return array_map(static fn ($r) => $r['masuk'], $this->ringkasan($awal, $akhir)['per_hari']);
    }
}
