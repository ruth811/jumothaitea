<?php

namespace App\Controllers\Owner;

use App\Controllers\BaseAplikasi;
use App\Services\LaporanService;

/** Peran Owner: laporan penjualan harian/bulanan dan pemasukan, pengeluaran, keuntungan (FR-17, FR-18, UC19, S-16). */
class LaporanController extends BaseAplikasi
{
    public function index()
    {
        [$jenis, $nilai, $awal, $akhir, $judul] = $this->periode();

        return view('owner/laporan', [
            'jenis' => $jenis, 'nilai' => $nilai, 'judulPeriode' => $judul,
            'data' => (new LaporanService())->ringkasan($awal, $akhir),
        ]);
    }

    /** Unduh laporan sebagai CSV (dibuka di Excel). Pemisah titik koma agar cocok dengan Excel berbahasa Indonesia. */
    public function unduh()
    {
        [$jenis, $nilai, $awal, $akhir, $judul] = $this->periode();
        $d = (new LaporanService())->ringkasan($awal, $akhir);

        $baris = [
            ['Laporan Jumothaitea', $judul],
            [],
            ['Pemasukan (pembayaran lunas)', (int) round($d['pemasukan'])],
            ['Jumlah transaksi lunas', $d['jumlah_transaksi']],
            ['Pengeluaran', (int) round($d['pengeluaran'])],
            ['Keuntungan', (int) round($d['keuntungan'])],
            [],
            ['Menu terlaris', 'Terjual', 'Pemasukan'],
        ];
        foreach ($d['menu_terlaris'] as $m) {
            $baris[] = [$m['nama_menu'], (int) $m['terjual'], (int) round((float) $m['pemasukan'])];
        }
        $baris[] = [];
        $baris[] = ['Metode pembayaran', 'Transaksi', 'Total'];
        foreach ($d['metode'] as $m) {
            $baris[] = [$m['metode'], (int) $m['n'], (int) round((float) $m['total'])];
        }
        $baris[] = [];
        $baris[] = ['Tanggal', 'Pemasukan', 'Pengeluaran'];
        foreach ($d['per_hari'] as $tgl => $v) {
            $baris[] = [$tgl, (int) round($v['masuk']), (int) round($v['keluar'])];
        }

        $f = fopen('php://temp', 'r+');
        fwrite($f, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8
        foreach ($baris as $b) {
            fputcsv($f, $b, ';', '"', '');
        }
        rewind($f);
        $isi = stream_get_contents($f);

        return $this->response->download('laporan-jumothaitea-' . $nilai . '.csv', $isi)->setContentType('text/csv; charset=utf-8');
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
