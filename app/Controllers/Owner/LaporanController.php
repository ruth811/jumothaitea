<?php

namespace App\Controllers\Owner;

use App\Controllers\BaseAplikasi;
use App\Libraries\XlsxSederhana;
use App\Services\LaporanService;

/** Peran Owner: laporan penjualan harian/bulanan dan pemasukan, pengeluaran, keuntungan (FR-17, FR-18, UC19, S-16). */
class LaporanController extends BaseAplikasi
{
    public function index()
    {
        [$jenis, $nilai, $awal, $akhir, $judul] = $this->periode();
        $saring = $this->saringan();
        $perHalaman = $this->perHalaman();
        $layanan = new LaporanService();

        return view('owner/laporan', [
            'jenis' => $jenis, 'nilai' => $nilai, 'judulPeriode' => $judul,
            'data' => $layanan->ringkasan($awal, $akhir),
            'saring' => $saring,
            'perHalaman' => $perHalaman,
            'trx' => $layanan->transaksi($awal, $akhir, $saring, max(1, (int) $this->request->getGet('hal')), $perHalaman === 0 ? 100000 : $perHalaman),
        ]);
    }

    /** @return array{jenis: string, metode: string, cari: string} saringan daftar transaksi dari query string */
    private function saringan(): array
    {
        return [
            'jenis' => (string) $this->request->getGet('f_jenis'),
            'metode' => (string) $this->request->getGet('f_metode'),
            'cari' => mb_substr(trim((string) $this->request->getGet('cari')), 0, 12),
        ];
    }

    /** Baris per halaman: 20 (bawaan), 50, 100, atau 0 = semua (untuk dicetak). */
    private function perHalaman(): int
    {
        $n = (int) ($this->request->getGet('per') ?? 20);

        return in_array($n, [20, 50, 100, 0], true) ? $n : 20;
    }

    /** Unduh data mentah CSV (pemisah koma) untuk diolah aplikasi lain. Untuk dibaca/dicetak, pakai unduhExcel(). */
    public function unduh()
    {
        [$jenis, $nilai, $awal, $akhir, $judul] = $this->periode();
        $d = (new LaporanService())->ringkasan($awal, $akhir);

        $baris = [
            ['Laporan Jumothaitea', $judul],
            [],
            ['Pemasukan (pembayaran lunas)', (int) round($d['pemasukan'])],
            ['Jumlah transaksi lunas', $d['jumlah_transaksi']],
            ['Rata-rata per transaksi', (int) $d['rata_rata']],
            ['Item terjual', $d['item_terjual']],
            ['Pesanan dibatalkan', $d['pesanan_batal']],
            ['Pengeluaran', (int) round($d['pengeluaran'])],
            ['Keuntungan', (int) round($d['keuntungan'])],
            [],
            ['Menu terlaris', 'Kategori', 'Terjual', 'Pemasukan'],
        ];
        foreach ($d['menu_terlaris'] as $m) {
            $baris[] = [$m['nama_menu'], $m['nama_kategori'], (int) $m['terjual'], (int) round((float) $m['pemasukan'])];
        }
        $baris[] = [];
        $baris[] = ['Jenis pesanan', 'Transaksi', 'Total'];
        foreach ($d['jenis'] as $m) {
            $baris[] = [$m['jenis_pesanan'], (int) $m['n'], (int) round((float) $m['total'])];
        }
        $baris[] = [];
        $baris[] = ['Metode pembayaran', 'Transaksi', 'Total'];
        foreach ($d['metode'] as $m) {
            $baris[] = [$m['metode'], (int) $m['n'], (int) round((float) $m['total'])];
        }
        $baris[] = [];
        $baris[] = ['Pemakaian bahan & kemasan', 'Jenis', 'Terpakai', 'Satuan', 'Stok sekarang'];
        foreach (['bahan' => 'Bahan resep', 'kemasan' => 'Kemasan bawa pulang'] as $k => $label) {
            foreach ($d['pemakaian'][$k] as $m) {
                $baris[] = [$m['nama_bahan'], $label, angka($m['terpakai']), $m['satuan'], angka($m['stok'])];
            }
        }
        $baris[] = [];
        $baris[] = ['Tanggal', 'Transaksi', 'Pemasukan', 'Pengeluaran'];
        foreach ($d['per_hari'] as $tgl => $v) {
            $baris[] = [$tgl, $v['n'], (int) round($v['masuk']), (int) round($v['keluar'])];
        }
        $baris[] = [];
        $baris[] = ['Daftar transaksi', 'Waktu lunas', 'Jenis', 'Metode', 'Item', 'Rincian', 'Total'];
        foreach ((new LaporanService())->transaksi($awal, $akhir, [], 1, 100000)['baris'] as $t) {
            $baris[] = [$t['kode_pesanan'], date('Y-m-d H:i', strtotime($t['waktu_lunas'])), $t['jenis_pesanan'], $t['metode'], (int) $t['jumlah_item'], $t['rincian'], (int) round((float) $t['jumlah_tagihan'])];
        }

        $f = fopen('php://temp', 'r+');
        fwrite($f, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8
        foreach ($baris as $b) {
            fputcsv($f, $b, ',', '"', '');
        }
        rewind($f);
        $isi = stream_get_contents($f);

        return $this->response->download('laporan-jumothaitea-' . $nilai . '.csv', $isi)->setContentType('text/csv; charset=utf-8');
    }

    /**
     * Unduh laporan sebagai berkas Excel (.xlsx) yang rapi: lembar Ringkasan, Transaksi (satu baris per pesanan),
     * Detail Item, Menu Terlaris, Per Hari/Per Jam, Bahan & Kemasan, dan Pengeluaran.
     */
    public function unduhExcel()
    {
        [$jenis, $nilai, $awal, $akhir, $judul] = $this->periode();
        $svc = new LaporanService();
        $d = $svc->ringkasan($awal, $akhir);
        $trx = array_reverse($svc->transaksi($awal, $akhir, [], 1, 100000)['baris']); // urut dari yang paling awal
        $item = $svc->detailItem($awal, $akhir);
        $keluar = $svc->daftarPengeluaran($awal, $akhir);

        $J = ['dine-in' => 'Dine-in', 'takeaway' => 'Takeaway', 'delivery' => 'Delivery'];
        $M = ['tunai' => 'Tunai', 'transfer' => 'Transfer', 'QRIS' => 'QRIS', 'platform' => 'Platform'];
        $K = ['bahan baku' => 'Bahan baku', 'operasional' => 'Operasional', 'lainnya' => 'Lainnya'];
        $hariNama = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        $t = static fn ($v, $s = 'teks') => ['v' => $v, 's' => $s];
        $rp = static fn ($v) => ['v' => (float) $v, 's' => 'rupiah'];
        $n = static fn ($v) => ['v' => (int) $v, 's' => 'angka'];
        $kepala = static fn (array $judul) => array_map(static fn ($j) => ['v' => $j, 's' => 'kepala'], $judul);
        $pemasukan = (float) $d['pemasukan'];
        $porsi = static fn ($v) => ['v' => $pemasukan > 0 ? round((float) $v / $pemasukan, 4) : 0, 's' => 'persen'];
        $judulAtas = static fn (string $sub, string $gabung) => [
            [['v' => 'Laporan Jumothaitea · ' . $sub, 's' => 'judul']],
            [['v' => 'Periode: ' . $judul . ' (' . $jenis . ') · dibuat ' . tanggal_singkat(time()) . ' ' . date('H.i'), 's' => 'subjudul']],
            [],
        ];
        $x = new XlsxSederhana();

        // 1. Ringkasan
        $r = $judulAtas('Ringkasan', 'A1:D1');
        $r[] = $kepala(['Ringkasan', 'Nilai', '', '']);
        $r[] = [$t('Pemasukan (pembayaran lunas)', 'label'), ['v' => $pemasukan, 's' => 'nilai_rupiah']];
        $r[] = [$t('Pengeluaran', 'label'), ['v' => (float) $d['pengeluaran'], 's' => 'nilai_rupiah']];
        $r[] = [$t('Keuntungan (pemasukan − pengeluaran)', 'label'), ['v' => (float) $d['keuntungan'], 's' => 'nilai_rupiah']];
        $r[] = [$t('Jumlah transaksi lunas', 'label'), ['v' => $d['jumlah_transaksi'], 's' => 'nilai_angka']];
        $r[] = [$t('Rata-rata per transaksi', 'label'), ['v' => (float) $d['rata_rata'], 's' => 'nilai_rupiah']];
        $r[] = [$t('Item (porsi) terjual', 'label'), ['v' => $d['item_terjual'], 's' => 'nilai_angka']];
        $r[] = [$t('Pesanan dibatalkan (tidak dihitung)', 'label'), ['v' => $d['pesanan_batal'], 's' => 'nilai_angka']];
        $r[] = [$t('Jumlah catatan pengeluaran', 'label'), ['v' => $d['jumlah_pengeluaran'], 's' => 'nilai_angka']];
        $gabung = ['A1:D1', 'A2:D2', 'B4:D4'];
        foreach ([5, 6, 7, 8, 9, 10, 11, 12] as $baris) {
            $gabung[] = 'B' . $baris . ':D' . $baris;
        }
        $bagian = function (string $judulBagian, array $kolom, array $data, callable $isi) use (&$r, $kepala) {
            $r[] = [];
            $r[] = [['v' => $judulBagian, 's' => 'bagian']];
            $r[] = $kepala($kolom);
            $awal = count($r) + 1;
            foreach ($data as $baris) {
                $r[] = $isi($baris);
            }
            if ($data === []) {
                $r[] = [['v' => 'Tidak ada data pada periode ini.', 's' => 'teks']];
            }

            return [$awal, count($r)];
        };
        $tot = function (array $rentang, array $kol) use (&$r, $pemasukan) {
            [$a, $b] = $rentang;
            if ($b < $a) {
                return;
            }
            $baris = [['v' => 'Total', 's' => 'total']];
            foreach ($kol as $i => $jenisKol) {
                $huruf = XlsxSederhana::kolom($i + 1);
                $baris[] = $jenisKol === '' ? ['v' => '', 's' => 'total'] : ['f' => "SUM({$huruf}{$a}:{$huruf}{$b})", 's' => $jenisKol];
            }
            $r[] = $baris;
        };
        $rg = $bagian('Penjualan per jenis pesanan', ['Jenis pesanan', 'Transaksi', 'Total', 'Porsi'], $d['jenis'], fn ($b) => [$t($J[$b['jenis_pesanan']] ?? $b['jenis_pesanan']), $n($b['n']), $rp($b['total']), $porsi($b['total'])]);
        $tot($rg, ['total_angka', 'total_rupiah', '']);
        $rg = $bagian('Penjualan per metode pembayaran', ['Metode', 'Transaksi', 'Total', 'Porsi'], $d['metode'], fn ($b) => [$t($M[$b['metode']] ?? $b['metode']), $n($b['n']), $rp($b['total']), $porsi($b['total'])]);
        $tot($rg, ['total_angka', 'total_rupiah', '']);
        $rg = $bagian('Penjualan per kategori menu', ['Kategori', 'Porsi terjual', 'Pemasukan', 'Porsi'], $d['kategori'], fn ($b) => [$t($b['nama_kategori']), $n($b['terjual']), $rp($b['pemasukan']), $porsi($b['pemasukan'])]);
        $tot($rg, ['total_angka', 'total_rupiah', '']);
        $rg = $bagian('Pengeluaran per kategori', ['Kategori', 'Catatan', 'Total', ''], $d['pengeluaran_kategori'], fn ($b) => [$t($K[$b['kategori']] ?? $b['kategori']), $n($b['n']), $rp($b['total'])]);
        $tot($rg, ['total_angka', 'total_rupiah']);
        $r[] = [];
        $r[] = [['v' => 'Pemasukan dihitung dari pembayaran berstatus lunas menurut waktu lunasnya. Pesanan dibatalkan dan pembayaran belum dikonfirmasi tidak dihitung.', 's' => 'catatan']];
        $gabung[] = 'A' . count($r) . ':D' . count($r);
        $x->tambahLembar('Ringkasan', $r, ['lebar' => [38, 16, 18, 12], 'gabung' => $gabung, 'tinggi' => [count($r) => 32]]);

        // 2. Transaksi: satu baris per pesanan
        $r = $judulAtas('Daftar Transaksi', 'A1:J1');
        $r[] = $kepala(['No', 'Tanggal', 'Jam', 'Kode', 'Jenis', 'Meja / Platform', 'Metode', 'Pesanan', 'Item', 'Total']);
        $tinggi = [];
        foreach ($trx as $i => $b) {
            $baris = substr_count((string) $b['rincian'], ', ') + 1;
            if ($baris > 1) {
                $tinggi[count($r) + 1] = 15 * $baris; // satu menu per baris di dalam sel
            }
            $w = strtotime($b['waktu_lunas']);
            $r[] = [['v' => $i + 1, 's' => 'tengah'], $t(tanggal_singkat($w)), ['v' => date('H.i', $w), 's' => 'tengah'], $t($b['kode_pesanan']), $t($J[$b['jenis_pesanan']] ?? $b['jenis_pesanan']),
                $t($b['jenis_pesanan'] === 'dine-in' ? ($b['nomor_meja'] ? 'Meja ' . $b['nomor_meja'] : '-') : ($b['platform'] ?: '-')), $t($M[$b['metode']] ?? $b['metode']),
                $t(str_replace(', ', "\n", (string) $b['rincian']), 'teks_bungkus'), $n($b['jumlah_item']), $rp($b['jumlah_tagihan'])];
        }
        $akhirBaris = count($r);
        if ($trx !== []) {
            $r[] = [['v' => 'Total ' . count($trx) . ' transaksi', 's' => 'total'], ['v' => '', 's' => 'total'], ['v' => '', 's' => 'total'], ['v' => '', 's' => 'total'], ['v' => '', 's' => 'total'], ['v' => '', 's' => 'total'], ['v' => '', 's' => 'total'], ['v' => '', 's' => 'total'],
                ['f' => 'SUM(I5:I' . $akhirBaris . ')', 'v' => array_sum(array_column($trx, 'jumlah_item')), 's' => 'total_angka'], ['f' => 'SUM(J5:J' . $akhirBaris . ')', 'v' => $d['pemasukan'], 's' => 'total_rupiah']];
        } else {
            $r[] = [$t('Tidak ada transaksi lunas pada periode ini.')];
        }
        $x->tambahLembar('Transaksi', $r, ['lebar' => [6, 13, 7, 12, 11, 15, 10, 38, 7, 14], 'gabung' => ['A1:J1', 'A2:J2'], 'beku' => 4, 'filter' => $trx !== [] ? 'A4:J' . $akhirBaris : null, 'lanskap' => true, 'tinggi' => $tinggi]);

        // 3. Detail item
        $r = $judulAtas('Detail Item Terjual', 'A1:J1');
        $r[] = $kepala(['No', 'Tanggal', 'Jam', 'Kode', 'Jenis', 'Menu', 'Kategori', 'Jumlah', 'Harga', 'Subtotal']);
        foreach ($item as $i => $b) {
            $w = strtotime($b['waktu_lunas']);
            $r[] = [['v' => $i + 1, 's' => 'tengah'], $t(tanggal_singkat($w)), ['v' => date('H.i', $w), 's' => 'tengah'], $t($b['kode_pesanan']), $t($J[$b['jenis_pesanan']] ?? $b['jenis_pesanan']), $t($b['nama_menu']), $t($b['nama_kategori']), $n($b['jumlah']), $rp($b['harga_satuan']), $rp($b['subtotal'])];
        }
        $akhirBaris = count($r);
        if ($item !== []) {
            $r[] = [['v' => 'Total', 's' => 'total'], ['v' => '', 's' => 'total'], ['v' => '', 's' => 'total'], ['v' => '', 's' => 'total'], ['v' => '', 's' => 'total'], ['v' => '', 's' => 'total'], ['v' => '', 's' => 'total'],
                ['f' => 'SUM(H5:H' . $akhirBaris . ')', 's' => 'total_angka'], ['v' => '', 's' => 'total'], ['f' => 'SUM(J5:J' . $akhirBaris . ')', 's' => 'total_rupiah']];
        } else {
            $r[] = [$t('Tidak ada item terjual pada periode ini.')];
        }
        $x->tambahLembar('Detail Item', $r, ['lebar' => [6, 13, 7, 12, 11, 22, 14, 9, 12, 14], 'gabung' => ['A1:J1', 'A2:J2'], 'beku' => 4, 'filter' => $item !== [] ? 'A4:J' . $akhirBaris : null, 'lanskap' => true]);

        // 4. Menu terlaris
        $r = $judulAtas('Menu Terlaris', 'A1:F1');
        $r[] = $kepala(['Peringkat', 'Menu', 'Kategori', 'Terjual', 'Pemasukan', 'Porsi pemasukan']);
        foreach ($d['menu_terlaris'] as $i => $b) {
            $r[] = [['v' => $i + 1, 's' => 'tengah'], $t($b['nama_menu']), $t($b['nama_kategori']), $n($b['terjual']), $rp($b['pemasukan']), $porsi($b['pemasukan'])];
        }
        $akhirBaris = count($r);
        if ($d['menu_terlaris'] !== []) {
            $r[] = [['v' => 'Total', 's' => 'total'], ['v' => '', 's' => 'total'], ['v' => '', 's' => 'total'], ['f' => 'SUM(D5:D' . $akhirBaris . ')', 's' => 'total_angka'], ['f' => 'SUM(E5:E' . $akhirBaris . ')', 's' => 'total_rupiah'], ['v' => '', 's' => 'total']];
        } else {
            $r[] = [$t('Belum ada penjualan lunas pada periode ini.')];
        }
        $x->tambahLembar('Menu Terlaris', $r, ['lebar' => [11, 24, 15, 10, 15, 16], 'gabung' => ['A1:F1', 'A2:F2'], 'beku' => 4]);

        // 5. Per hari (bulanan) atau per jam (harian)
        if ($jenis === 'bulanan') {
            $r = $judulAtas('Per Hari', 'A1:F1');
            $r[] = $kepala(['Tanggal', 'Hari', 'Transaksi', 'Pemasukan', 'Pengeluaran', 'Selisih']);
            foreach ($d['per_hari'] as $tgl => $v) {
                $no = count($r) + 1;
                $r[] = [$t(tanggal_singkat($tgl)), $t($hariNama[(int) date('w', strtotime($tgl))]), $n($v['n']), $rp($v['masuk']), $rp($v['keluar']), ['f' => "D{$no}-E{$no}", 'v' => $v['masuk'] - $v['keluar'], 's' => 'rupiah']];
            }
            $akhirBaris = count($r);
            $r[] = [['v' => 'Total', 's' => 'total'], ['v' => '', 's' => 'total'], ['f' => "SUM(C5:C{$akhirBaris})", 's' => 'total_angka'], ['f' => "SUM(D5:D{$akhirBaris})", 's' => 'total_rupiah'], ['f' => "SUM(E5:E{$akhirBaris})", 's' => 'total_rupiah'], ['f' => "SUM(F5:F{$akhirBaris})", 's' => 'total_rupiah']];
            $x->tambahLembar('Per Hari', $r, ['lebar' => [14, 10, 11, 15, 15, 15], 'gabung' => ['A1:F1', 'A2:F2'], 'beku' => 4]);
        } else {
            $r = $judulAtas('Per Jam', 'A1:C1');
            $r[] = $kepala(['Jam', 'Transaksi', 'Pemasukan']);
            foreach ($d['per_jam'] as $jam => $v) {
                if ($v['n'] > 0) {
                    $r[] = [['v' => sprintf('%02d.00–%02d.59', $jam, $jam), 's' => 'tengah'], $n($v['n']), $rp($v['masuk'])];
                }
            }
            $akhirBaris = count($r);
            if ($akhirBaris >= 5) {
                $r[] = [['v' => 'Total', 's' => 'total'], ['f' => "SUM(B5:B{$akhirBaris})", 's' => 'total_angka'], ['f' => "SUM(C5:C{$akhirBaris})", 's' => 'total_rupiah']];
            } else {
                $r[] = [$t('Belum ada penjualan lunas pada hari ini.')];
            }
            $x->tambahLembar('Per Jam', $r, ['lebar' => [16, 12, 16], 'gabung' => ['A1:C1', 'A2:C2'], 'beku' => 4]);
        }

        // 6. Bahan & kemasan
        $r = $judulAtas('Pemakaian Bahan & Kemasan', 'A1:G1');
        $r[] = $kepala(['Nama', 'Jenis', 'Terpakai', 'Satuan', 'Stok sekarang', 'Batas minimum', 'Status']);
        foreach (['bahan' => 'Bahan resep', 'kemasan' => 'Kemasan bawa pulang'] as $k => $label) {
            foreach ($d['pemakaian'][$k] as $b) {
                $tipis = (float) $b['stok'] <= (float) $b['batas_minimum'];
                $r[] = [$t($b['nama_bahan']), $t($label), ['v' => (float) $b['terpakai'], 's' => 'desimal'], $t($b['satuan']), ['v' => (float) $b['stok'], 's' => 'desimal'], ['v' => (float) $b['batas_minimum'], 's' => 'desimal'], $tipis ? ['v' => 'Menipis', 's' => 'peringatan'] : $t('Aman')];
            }
        }
        if (count($r) === 4) {
            $r[] = [$t('Tidak ada pemakaian bahan karena pesanan pada periode ini.')];
        }
        $r[] = [];
        $r[] = [['v' => 'Terpakai = pemakaian karena pesanan pada periode ini (sudah dikurangi stok yang dikembalikan saat pesanan dibatalkan). Kemasan hanya dipakai pesanan takeaway dan delivery.', 's' => 'catatan']];
        $x->tambahLembar('Bahan & Kemasan', $r, ['lebar' => [26, 20, 12, 9, 14, 14, 11], 'gabung' => ['A1:G1', 'A2:G2', 'A' . count($r) . ':G' . count($r)], 'beku' => 4, 'tinggi' => [count($r) => 32]]);

        // 7. Pengeluaran
        $r = $judulAtas('Pengeluaran', 'A1:D1');
        $r[] = $kepala(['Tanggal', 'Kategori', 'Keterangan', 'Nominal']);
        foreach ($keluar as $b) {
            $r[] = [$t(tanggal_singkat($b['tanggal'])), $t($K[$b['kategori']] ?? $b['kategori']), $t((string) $b['keterangan'], 'teks_bungkus'), $rp($b['nominal'])];
        }
        $akhirBaris = count($r);
        if ($keluar !== []) {
            $r[] = [['v' => 'Total', 's' => 'total'], ['v' => '', 's' => 'total'], ['v' => '', 's' => 'total'], ['f' => "SUM(D5:D{$akhirBaris})", 's' => 'total_rupiah']];
        } else {
            $r[] = [$t('Tidak ada pengeluaran pada periode ini.')];
        }
        $x->tambahLembar('Pengeluaran', $r, ['lebar' => [14, 14, 44, 15], 'gabung' => ['A1:D1', 'A2:D2'], 'beku' => 4]);

        return $this->response->download('laporan-jumothaitea-' . $nilai . '.xlsx', $x->hasil())
            ->setContentType('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }

    /** @return array{0: string, 1: string, 2: string, 3: string, 4: string} jenis, nilai, awal (inklusif), akhir (eksklusif), judul */
    private function periode(): array
    {
        $jenis = $this->request->getGet('jenis') === 'bulanan' ? 'bulanan' : 'harian';
        $nilai = (string) $this->request->getGet('periode');
        if ($jenis === 'bulanan') {
            if (! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $nilai)) {
                $nilai = date('Y-m');
            }
            $awal = $nilai . '-01';

            return [$jenis, $nilai, $awal, date('Y-m-d', strtotime($awal . ' +1 month')), nama_bulan($nilai)];
        }
        $t = \DateTime::createFromFormat('!Y-m-d', $nilai);
        if ($t === false || $t->format('Y-m-d') !== $nilai) {
            $nilai = date('Y-m-d');
        }

        return [$jenis, $nilai, $nilai, date('Y-m-d', strtotime($nilai . ' +1 day')), tanggal_singkat($nilai)];
    }
}
