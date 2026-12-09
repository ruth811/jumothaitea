<?php

namespace App\Controllers\Pelanggan;

use App\Controllers\BaseAplikasi;
use App\Models\PesananModel;
use App\Services\QrisService;

/** UC05 lihat status pesanan dengan kode tanpa login (FR-04), layar S-26 sampai S-28. */
class StatusController extends BaseAplikasi
{
    public function index()
    {
        $kode = strtoupper(trim((string) $this->request->getGet('kode')));
        $data = ['kode' => $kode, 'pesanan' => null, 'bayar' => null];

        if ($kode !== '') {
            $model = new PesananModel();
            $p = kode_valid($kode) ? $model->where('kode_pesanan', $kode)->first() : null;
            if ($p === null) {
                $data['galat'] = 'Kode pesanan tidak ditemukan. Periksa lagi, contoh: A017-K4M.';
            } else {
                (new QrisService())->batalkanKedaluwarsa((int) $p['id_pesanan']);
                $data['pesanan'] = $model->denganDetail([$model->find($p['id_pesanan'])])[0];
                $data['bayar'] = $model->db->table('pembayaran')->where('id_pesanan', $p['id_pesanan'])->get()->getRowArray();
            }
        }

        return view('pelanggan/status', $data);
    }
}
