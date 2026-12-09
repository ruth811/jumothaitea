<?php

namespace App\Controllers\Pelanggan;

use App\Controllers\BaseAplikasi;
use App\Enums\JenisPesanan;
use App\Enums\MetodePembayaran;
use App\Models\MenuModel;
use App\Services\PesananService;
use DomainException;

/** Pemesanan mandiri pelanggan (FR-03, FR-20, UC03, UC04), layar S-20 dan S-21. */
class PesanController extends BaseAplikasi
{
    /** Dari halaman menu: simpan pilihan menu ke keranjang (sesi), lalu ke "Pesanan Anda". */
    public function keranjang()
    {
        $items = $this->itemDariForm();
        if ($items === null) {
            return redirect()->back()->with('galat', 'Jumlah harus berupa angka bulat 0 sampai 99.');
        }
        $keranjang = session('keranjang') ?? ['meja' => null];
        $keranjang['items'] = $items;
        session()->set('keranjang', $keranjang);

        if ($items === []) {
            return redirect()->to('/menu')->with('galat', 'Pilih minimal satu menu.');
        }

        return redirect()->to('/pesan');
    }

    /** S-20/S-21: ringkasan pesanan, jenis pesanan, nomor meja, metode pembayaran. */
    public function index()
    {
        $keranjang = session('keranjang') ?? [];
        $items = $keranjang['items'] ?? [];
        if ($items === []) {
            return redirect()->to('/menu')->with('galat', 'Keranjang masih kosong. Pilih menu dulu.');
        }
        $menu = (new MenuModel())->tersedia()->whereIn('id_menu', array_keys($items))->findAll();
        $baris = [];
        $total = 0;
        foreach ($menu as $m) {
            $q = $items[(int) $m['id_menu']];
            $baris[] = $m + ['jumlah' => $q, 'subtotal' => $q * (float) $m['harga']];
            $total += $q * (float) $m['harga'];
        }

        return view('pelanggan/pesanan', ['baris' => $baris, 'total' => $total, 'meja' => $keranjang['meja'] ?? null, 'items' => $items]);
    }

    public function kirim()
    {
        $items = $this->itemDariForm();
        $jenis = JenisPesanan::tryFrom((string) $this->request->getPost('jenis_pesanan'));
        $metode = MetodePembayaran::tryFrom((string) $this->request->getPost('metode'));
        $meja = trim((string) $this->request->getPost('nomor_meja'));
        $galat = [];

        if ($items === null) {
            $galat['item'] = 'Jumlah harus berupa angka bulat 0 sampai 99.';
        } elseif ($items === []) {
            $galat['item'] = 'Pilih minimal satu menu.';
        }
        if (! in_array($jenis, [JenisPesanan::DineIn, JenisPesanan::Takeaway], true)) {
            $galat['jenis_pesanan'] = 'Pilih dine-in atau takeaway.';
        } elseif ($jenis === JenisPesanan::DineIn && ! preg_match('/^[A-Za-z0-9\-]{1,10}$/', $meja)) {
            $galat['nomor_meja'] = 'Nomor meja wajib diisi untuk dine-in (huruf atau angka, maksimal 10).';
        }
        if (! in_array($metode, [MetodePembayaran::Qris, MetodePembayaran::Tunai], true)) {
            $galat['metode'] = 'Pilih metode pembayaran QRIS atau tunai.';
        }
        if ($items !== null) {
            $keranjang = session('keranjang') ?? [];
            $keranjang['items'] = $items;
            session()->set('keranjang', $keranjang);
        }
        if ($galat !== []) {
            return redirect()->to('/pesan')->withInput()->with('errors', $galat);
        }

        try {
            $pesanan = (new PesananService())->buatMandiri($jenis, $meja, $items, $metode);
        } catch (DomainException $e) {
            return redirect()->to('/pesan')->withInput()->with('errors', ['item' => $e->getMessage()]);
        }
        session()->remove('keranjang');
        // Pelanggan hanya boleh membuka halaman bayar pesanannya sendiri (NFR-03): kode disimpan di sesi.
        $milik = session('pesanan_saya') ?? [];
        $milik[] = $pesanan['kode_pesanan'];
        session()->set('pesanan_saya', array_slice(array_unique($milik), -10));

        return redirect()->to('/bayar/' . $pesanan['kode_pesanan']);
    }

    /** @return array<int,int>|null peta id_menu => jumlah (> 0); null bila ada jumlah tidak valid */
    private function itemDariForm(): ?array
    {
        $hasil = [];
        foreach ((array) $this->request->getPost('item') as $idMenu => $jumlah) {
            if ($jumlah === '' || $jumlah === null) {
                continue;
            }
            if (! ctype_digit((string) $jumlah) || (int) $jumlah > 99 || ! ctype_digit((string) $idMenu)) {
                return null;
            }
            if ((int) $jumlah > 0) {
                $hasil[(int) $idMenu] = (int) $jumlah;
            }
        }

        return $hasil;
    }
}
