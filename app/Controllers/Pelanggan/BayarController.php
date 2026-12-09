<?php

namespace App\Controllers\Pelanggan;

use App\Controllers\BaseAplikasi;
use App\Libraries\QrisSimulator;
use App\Models\PesananModel;
use App\Services\QrisService;

/** Pembayaran pesanan mandiri: QRIS (S-22, S-23, S-24) atau tunai di kasir (S-25). FR-20, FR-21. */
class BayarController extends BaseAplikasi
{
    public function tampil(string $kode)
    {
        [$pesanan, $bayar] = $this->muat($kode);
        if ($pesanan === null) {
            return redirect()->to('/status')->with('galat', 'Pesanan tidak ditemukan atau bukan milik perangkat ini. Cek status dengan kode pesanan.');
        }

        $data = ['pesanan' => $pesanan, 'bayar' => $bayar];
        if ($bayar['status'] === 'lunas') {
            return view('pelanggan/bayar_berhasil', $data);
        }
        if ($pesanan['status'] === 'dibatalkan') {
            return view('pelanggan/bayar_kedaluwarsa', $data);
        }
        if ($bayar['metode'] === 'QRIS') {
            $data['qr'] = QrisSimulator::svg($bayar['id_transaksi_penyedia']);
            $data['sisaDetik'] = max(0, strtotime($bayar['batas_waktu_qris']) - time());
            $data['modeUji'] = env('qris.mode', 'simulasi') === 'simulasi';

            return view('pelanggan/bayar_qris', $data);
        }

        return view('pelanggan/bayar_tunai', $data);
    }

    /** Tombol "Mode uji": simulator berperan sebagai penyedia QRIS dan mengirim notifikasi bertanda tangan. */
    public function simulasi(string $kode)
    {
        if (env('qris.mode', 'simulasi') !== 'simulasi') {
            return redirect()->to('/bayar/' . $kode);
        }
        [$pesanan, $bayar] = $this->muat($kode);
        if ($pesanan === null || $bayar['metode'] !== 'QRIS') {
            return redirect()->to('/status');
        }
        $n = QrisSimulator::notifikasiBerhasil($bayar['id_transaksi_penyedia'], $pesanan['kode_pesanan'], (float) $bayar['jumlah_tagihan']);
        [$kodeHttp, $pesan] = (new QrisService())->terimaNotifikasi($n['isi'], $n['tanda_tangan']);
        if ($kodeHttp !== 200) {
            session()->setFlashdata('galat', $pesan);
        }

        return redirect()->to('/bayar/' . $kode);
    }

    /** @return array{0: ?array, 1: ?array} */
    private function muat(string $kode): array
    {
        $kode = strtoupper(trim($kode));
        if (! kode_valid($kode) || ! in_array($kode, session('pesanan_saya') ?? [], true)) {
            return [null, null];
        }
        $model = new PesananModel();
        $p = $model->where('kode_pesanan', $kode)->where('sumber', 'mandiri')->first();
        if ($p === null) {
            return [null, null];
        }
        (new QrisService())->batalkanKedaluwarsa((int) $p['id_pesanan']);
        $p = $model->denganDetail([$model->find($p['id_pesanan'])])[0];
        $bayar = $model->db->table('pembayaran')->where('id_pesanan', $p['id_pesanan'])->get()->getRowArray();

        return [$p, $bayar];
    }
}
