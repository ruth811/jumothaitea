<?php

namespace App\Controllers\Pelanggan;

use App\Controllers\BaseAplikasi;
use App\Models\MenuModel;

/** UC02 lihat menu (FR-02, S-19), titik awal pemesanan mandiri (FR-03). Nomor meja dari QR: /menu?meja=4 */
class MenuController extends BaseAplikasi
{
    public function index()
    {
        $meja = trim((string) $this->request->getGet('meja'));
        $meja = preg_match('/^[A-Za-z0-9\-]{1,10}$/', $meja) ? $meja : null;
        $keranjang = session('keranjang') ?? ['items' => [], 'meja' => null];
        if ($meja !== null && $meja !== ($keranjang['meja'] ?? null)) {
            $keranjang['meja'] = $meja;
            session()->set('keranjang', $keranjang);
        }

        return view('pelanggan/menu', [
            'kategori' => (new MenuModel())->daftarPerKategori(),
            'meja' => $keranjang['meja'] ?? null,
            'keranjang' => $keranjang['items'] ?? [],
        ]);
    }
}
