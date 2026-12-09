<?php

namespace App\Controllers\Waiter;

use App\Controllers\BaseAplikasi;
use App\Enums\JenisPesanan;
use App\Enums\PlatformDelivery;
use App\Enums\StatusPesanan;
use App\Models\MenuModel;
use App\Models\PesananModel;
use App\Services\PesananService;
use DomainException;

/** Peran Waiter: catat pesanan (UC06, UC07; S-02) dan daftar/batal pesanan (UC08; S-03). */
class PesananController extends BaseAplikasi
{
    /** S-02: form catat pesanan. */
    public function baru()
    {
        return view('waiter/catat', [
            'kategori' => (new MenuModel())->daftarPerKategori(),
            'jenisPesanan' => JenisPesanan::cases(),
            'platform' => PlatformDelivery::cases(),
        ]);
    }

    public function simpan()
    {
        [$data, $galat] = $this->bacaForm();
        if ($galat !== []) {
            return $this->kembaliDenganGalat($galat);
        }

        try {
            $pesanan = (new PesananService())->buatDariWaiter((int) session()->get('id_pengguna'), ...$data);
        } catch (DomainException $e) {
            return $this->kembaliDenganGalat(['item' => $e->getMessage()]);
        }

        return redirect()->to('/waiter/pesanan')
            ->with('sukses', "Pesanan {$pesanan['kode_pesanan']} tersimpan dan masuk antrean barista.");
    }

    /** UC08: form ubah pesanan (FR-07), sama dengan form catat dan terisi data pesanan. */
    public function ubah(int $id)
    {
        $model = new PesananModel();
        $p = $model->find($id);
        if ($p === null || $p['sumber'] !== 'waiter' || $p['status'] !== StatusPesanan::Menunggu->value) {
            return redirect()->to('/waiter/pesanan')->with('galat', 'Hanya pesanan waiter yang masih menunggu yang dapat diubah.');
        }

        return view('waiter/catat', [
            'kategori' => (new MenuModel())->daftarPerKategori(),
            'jenisPesanan' => JenisPesanan::cases(),
            'platform' => PlatformDelivery::cases(),
            'edit' => $model->denganDetail([$p])[0],
        ]);
    }

    public function perbarui(int $id)
    {
        [$data, $galat] = $this->bacaForm();
        if ($galat !== []) {
            return $this->kembaliDenganGalat($galat);
        }

        try {
            $pesanan = (new PesananService())->ubahDariWaiter($id, ...$data);
        } catch (DomainException $e) {
            return redirect()->to('/waiter/pesanan')->with('galat', $e->getMessage());
        }

        return redirect()->to('/waiter/pesanan')->with('sukses', "Pesanan {$pesanan['kode_pesanan']} diperbarui. Total sekarang " . rupiah($pesanan['total']) . '.');
    }

    /** @return array{0: array, 1: array<string,string>} argumen layanan (jenis, meja, platform, item) dan galat per kolom */
    private function bacaForm(): array
    {
        $jenis = JenisPesanan::tryFrom((string) $this->request->getPost('jenis_pesanan'));
        $galat = [];
        if ($jenis === null) {
            $galat['jenis_pesanan'] = 'Pilih jenis pesanan.';
        }

        $nomorMeja = trim((string) $this->request->getPost('nomor_meja'));
        if ($jenis === JenisPesanan::DineIn) {
            if ($nomorMeja === '') {
                $galat['nomor_meja'] = 'Nomor meja wajib diisi untuk dine-in.';
            } elseif (mb_strlen($nomorMeja) > 10) {
                $galat['nomor_meja'] = 'Nomor meja maksimal 10 karakter.';
            }
        }

        $platform = null;
        if ($jenis === JenisPesanan::Delivery) {
            $platform = PlatformDelivery::tryFrom((string) $this->request->getPost('platform'));
            if ($platform === null) {
                $galat['platform'] = 'Pilih platform untuk pesanan delivery.';
            }
        }

        $item = $this->itemDipilih($galat);
        if ($item === [] && ! isset($galat['item'])) {
            $galat['item'] = 'Pilih minimal satu menu.';
        }

        return [[$jenis, $nomorMeja, $platform, $item], $galat];
    }

    /** S-03: daftar pesanan hari ini. */
    public function index()
    {
        $model = new PesananModel();
        $pesanan = $model->denganDetail($model->hariIni()->orderBy('waktu_dibuat', 'DESC')->findAll());

        return view('waiter/daftar', ['pesanan' => $pesanan, 'menunggu' => StatusPesanan::Menunggu->value]);
    }

    public function batal(int $id)
    {
        $service = new PesananService();
        try {
            $kode = $service->ambil($id)['kode_pesanan'];
            $service->batalkan($id);
        } catch (DomainException $e) {
            return redirect()->back()->with('galat', $e->getMessage());
        }

        return redirect()->back()->with('sukses', "Pesanan {$kode} dibatalkan.");
    }

    /** @return array<int,int> peta id_menu => jumlah, hanya yang jumlahnya lebih dari 0 */
    private function itemDipilih(array &$galat): array
    {
        $hasil = [];
        foreach ((array) $this->request->getPost('item') as $idMenu => $jumlah) {
            if ($jumlah === '' || $jumlah === null) {
                continue;
            }
            if (! ctype_digit((string) $jumlah) || (int) $jumlah > 99) {
                $galat['item'] = 'Jumlah harus berupa angka bulat 0 sampai 99.';
                continue;
            }
            if ((int) $jumlah > 0) {
                $hasil[(int) $idMenu] = (int) $jumlah;
            }
        }

        return $hasil;
    }
}
