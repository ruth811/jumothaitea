<?php

namespace App\Controllers\Owner;

use App\Controllers\BaseAplikasi;
use App\Enums\StatusStok;
use App\Models\BahanBakuModel;
use App\Models\PesananModel;
use App\Services\LaporanService;
use App\Services\QrisService;
use Config\Database;

/** Peran Owner: dashboard ringkasan hari ini (FR-15, FR-18, S-05). */
class DashboardController extends BaseAplikasi
{
    public function index()
    {
        $db = Database::connect();
        (new QrisService())->batalkanKedaluwarsa();

        $hariIni = date('Y-m-d');
        $laporan = (new LaporanService())->ringkasan($hariIni, date('Y-m-d', strtotime('+1 day')));
        $pesanan = new PesananModel();
        $jumlahPesanan = $pesanan->hariIni()->whereNotIn('status', ['dibatalkan', 'menunggu pembayaran'])->countAllResults();
        $aktif = $db->table('pesanan')->whereIn('status', ['menunggu', 'diproses'])->countAllResults();

        // Perlu tindakan owner: pesanan waiter belum dibayar, pesanan mandiri tunai menunggu dibayar di kasir, dana belum dikonfirmasi.
        $belumDibayar = $db->table('pesanan p')
            ->join('pembayaran b', 'b.id_pesanan = p.id_pesanan', 'left')
            ->where('b.id_pembayaran IS NULL', null, false)
            ->whereIn('p.status', ['menunggu', 'diproses', 'selesai'])
            ->countAllResults();
        $tunaiMandiri = $db->table('pesanan p')->join('pembayaran b', 'b.id_pesanan = p.id_pesanan')
            ->where('p.sumber', 'mandiri')->where('p.status', 'menunggu pembayaran')->where('b.metode', 'tunai')->countAllResults();
        $belumDikonfirmasi = $db->table('pembayaran b')->join('pesanan p', 'p.id_pesanan = b.id_pesanan')
            ->where('b.status', 'belum dikonfirmasi')->where('p.sumber', 'waiter')->countAllResults();

        $grafik = (new LaporanService())->pemasukanHarian(7);

        $stokPerhatian = array_values(array_filter(
            (new BahanBakuModel())->orderBy('nama_bahan')->findAll(),
            static fn ($b) => StatusStok::dari($b['stok'], $b['batas_minimum']) !== StatusStok::Aman,
        ));

        $terbaru = $pesanan->where('status !=', 'menunggu pembayaran')->orderBy('waktu_dibuat', 'DESC')->limit(8)->findAll();
        $bayar = [];
        if ($terbaru !== []) {
            foreach ($db->table('pembayaran')->whereIn('id_pesanan', array_column($terbaru, 'id_pesanan'))->get()->getResultArray() as $b) {
                $bayar[$b['id_pesanan']] = $b;
            }
        }
        foreach ($terbaru as &$p) {
            $p['pembayaran'] = $bayar[$p['id_pesanan']] ?? null;
        }
        unset($p);

        return view('owner/dashboard', compact('laporan', 'jumlahPesanan', 'aktif', 'belumDibayar', 'tunaiMandiri', 'belumDikonfirmasi', 'grafik', 'stokPerhatian', 'terbaru'));
    }
}
