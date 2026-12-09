<?php

namespace App\Controllers\Barista;

use App\Controllers\BaseAplikasi;
use App\Enums\StatusPesanan;
use App\Models\PesananModel;
use App\Services\PesananService;
use DomainException;

/** Peran Barista: antrean pesanan (FR-08, S-04) dan ubah status (FR-09, UC10). */
class AntreanController extends BaseAplikasi
{
    public function index()
    {
        $model = new PesananModel();
        $semua = $model->denganDetail(
            $model->hariIni()
                ->whereIn('status', [StatusPesanan::Menunggu->value, StatusPesanan::Diproses->value, StatusPesanan::Selesai->value])
                ->orderBy('waktu_dibuat', 'ASC')->findAll()
        );

        $per = static fn (StatusPesanan $s) => array_values(array_filter($semua, static fn ($p) => $p['status'] === $s->value));

        return view('barista/antrean', [
            'menunggu' => $per(StatusPesanan::Menunggu),
            'diproses' => $per(StatusPesanan::Diproses),
            'selesai' => array_reverse($per(StatusPesanan::Selesai)),
        ]);
    }

    public function ubahStatus(int $id)
    {
        $tujuan = StatusPesanan::tryFrom((string) $this->request->getPost('status'));
        if (! in_array($tujuan, [StatusPesanan::Diproses, StatusPesanan::Selesai], true)) {
            return redirect()->back()->with('galat', 'Status tujuan tidak valid.');
        }

        try {
            (new PesananService())->ubahStatus($id, $tujuan);
        } catch (DomainException $e) {
            return redirect()->back()->with('galat', $e->getMessage());
        }

        return redirect()->to('/barista/antrean');
    }
}
