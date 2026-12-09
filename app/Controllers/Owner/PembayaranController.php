<?php

namespace App\Controllers\Owner;

use App\Controllers\BaseAplikasi;
use App\Enums\MetodePembayaran;
use App\Models\PesananModel;
use App\Services\PembayaranService;
use Config\Database;
use DomainException;
use InvalidArgumentException;

/** Peran Owner: pembayaran (FR-11, FR-12, FR-13), layar S-06, S-07, S-08. */
class PembayaranController extends BaseAplikasi
{
    public function index()
    {
        $db = Database::connect();
        $model = new PesananModel();

        $belumDibayar = $model->denganDetail(
            $db->table('pesanan p')->select('p.*')
                ->join('pembayaran b', 'b.id_pesanan = p.id_pesanan', 'left')
                ->where('b.id_pembayaran IS NULL', null, false)
                ->whereIn('p.status', ['menunggu', 'diproses', 'selesai'])
                ->orderBy('p.waktu_dibuat', 'ASC')->get()->getResultArray()
        );

        // Pesanan pelanggan (mandiri) yang memilih bayar tunai di kasir (FR-20). QRIS kedaluwarsa dibatalkan dulu.
        (new \App\Services\QrisService())->batalkanKedaluwarsa();
        $tunaiMandiri = $model->denganDetail(
            $db->table('pesanan p')->select('p.*')
                ->join('pembayaran b', 'b.id_pesanan = p.id_pesanan')
                ->where('p.sumber', 'mandiri')->where('p.status', 'menunggu pembayaran')->where('b.metode', 'tunai')
                ->orderBy('p.waktu_dibuat', 'ASC')->get()->getResultArray()
        );

        $dasar = $db->table('pembayaran b')->select('b.*, p.kode_pesanan, p.waktu_dibuat')
            ->join('pesanan p', 'p.id_pesanan = b.id_pesanan');

        $belumDikonfirmasi = (clone $dasar)->where('b.status', 'belum dikonfirmasi')->where('p.sumber', 'waiter')->orderBy('b.id_pembayaran')->get()->getResultArray();
        $riwayat = (clone $dasar)->where('b.status', 'lunas')->orderBy('b.id_pembayaran', 'DESC')->limit(30)->get()->getResultArray();

        return view('owner/pembayaran', compact('belumDibayar', 'tunaiMandiri', 'belumDikonfirmasi', 'riwayat'));
    }

    public function form(int $id)
    {
        $model = new PesananModel();
        $pesanan = $model->find($id);
        if ($pesanan === null) {
            return redirect()->to('/owner/pembayaran')->with('galat', 'Pesanan tidak ditemukan.');
        }

        return view('owner/pembayaran_form', [
            'pesanan' => $model->denganDetail([$pesanan])[0],
            // Pesanan mandiri hanya dicatat tunai di kasir; QRIS mandiri lunas otomatis lewat notifikasi (FR-21).
            'metode' => $pesanan['sumber'] === 'mandiri' ? [MetodePembayaran::Tunai] : MetodePembayaran::cases(),
        ]);
    }

    public function simpan(int $id)
    {
        $metode = MetodePembayaran::tryFrom((string) $this->request->getPost('metode'));
        $uang = $this->request->getPost('uang_diterima');
        $galat = [];

        if ($metode === null) {
            $galat['metode'] = 'Pilih metode pembayaran.';
        } elseif ($metode === MetodePembayaran::Tunai) {
            if ($uang === null || trim((string) $uang) === '') {
                $galat['uang_diterima'] = 'Uang diterima wajib diisi untuk pembayaran tunai.';
            } elseif (! is_numeric($uang)) {
                $galat['uang_diterima'] = 'Uang diterima harus berupa angka.';
            } elseif ((float) $uang < 0) {
                $galat['uang_diterima'] = 'Uang diterima tidak boleh negatif.';
            } elseif ((float) $uang > 9999999999) {
                $galat['uang_diterima'] = 'Nominal terlalu besar.';
            }
        }
        if ($galat !== []) {
            return $this->kembaliDenganGalat($galat);
        }

        try {
            $bayar = (new PembayaranService())->catat(
                $id,
                (int) session()->get('id_pengguna'),
                $metode,
                $metode === MetodePembayaran::Tunai ? $uang : null,
                (bool) $this->request->getPost('dana_masuk'),
            );
        } catch (InvalidArgumentException $e) {
            return $this->kembaliDenganGalat(['uang_diterima' => $e->getMessage()]);
        } catch (DomainException $e) {
            return redirect()->to('/owner/pembayaran')->with('galat', $e->getMessage());
        }

        $pesan = $bayar['status'] === 'lunas' ? 'Pembayaran tercatat lunas.' : 'Pembayaran tercatat, menunggu konfirmasi dana masuk.';
        if ($bayar['kembalian'] !== null && (float) $bayar['kembalian'] > 0) {
            $pesan .= ' Kembalian ' . rupiah($bayar['kembalian']) . '.';
        }

        return redirect()->to('/owner/pembayaran')->with('sukses', $pesan);
    }

    public function konfirmasi(int $id)
    {
        try {
            (new PembayaranService())->konfirmasi($id, (int) session()->get('id_pengguna'));
        } catch (DomainException $e) {
            return redirect()->back()->with('galat', $e->getMessage());
        }

        return redirect()->back()->with('sukses', 'Pembayaran dikonfirmasi lunas.');
    }
}
