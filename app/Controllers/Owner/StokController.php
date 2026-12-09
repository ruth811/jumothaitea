<?php

namespace App\Controllers\Owner;

use App\Controllers\BaseAplikasi;
use App\Enums\StatusStok;
use App\Models\BahanBakuModel;
use App\Services\StokService;
use Config\Database;

/**
 * Peran Owner: stok bahan baku (FR-14, FR-15, UC16, S-12 sampai S-14).
 * Stok dicatat manual oleh owner (tambah bahan, ubah stok setelah dicek) dan bertambah otomatis
 * saat owner mencatat pengeluaran pembelian bahan baku (FR-16). Stok berkurang otomatis saat pesanan masuk antrean
 * sesuai resep menu (StokService); setiap perubahan tercatat di riwayat stok.
 */
class StokController extends BaseAplikasi
{
    public function index()
    {
        $bahan = (new BahanBakuModel())->orderBy('nama_bahan')->findAll();
        $perhatian = 0;
        foreach ($bahan as &$b) {
            $b['status'] = StatusStok::dari($b['stok'], $b['batas_minimum']);
            $perhatian += $b['status'] === StatusStok::Aman ? 0 : 1;
        }
        unset($b);
        usort($bahan, static fn ($a, $b) => [$a['status'] === StatusStok::Aman, $a['nama_bahan']] <=> [$b['status'] === StatusStok::Aman, $b['nama_bahan']]);

        return view('owner/stok', compact('bahan', 'perhatian'));
    }

    public function baru()
    {
        return view('owner/stok_form', ['bahan' => null]);
    }

    public function simpan()
    {
        $galat = [];
        $nama = $this->teks('nama_bahan', 'Nama bahan', 100, $galat);
        $satuan = $this->teks('satuan', 'Satuan', 20, $galat);
        $stok = $this->angkaForm('stok', 'Stok awal', $galat, 0, 99999999);
        $batas = $this->angkaForm('batas_minimum', 'Batas minimum', $galat, 0, 99999999);
        if ($nama !== null && ! isset($galat['nama_bahan']) && (new BahanBakuModel())->where('LOWER(nama_bahan)', mb_strtolower($nama))->countAllResults() > 0) {
            $galat['nama_bahan'] = 'Bahan "' . $nama . '" sudah ada. Gunakan "Ubah stok".';
        }
        if ($galat !== []) {
            return $this->kembaliDenganGalat($galat);
        }
        $model = new BahanBakuModel();
        $db = Database::connect();
        $db->transBegin();
        $id = $model->insert(['nama_bahan' => $nama, 'satuan' => $satuan, 'stok' => 0, 'batas_minimum' => $batas]);
        if ($stok > 0) {
            (new StokService())->ubah($db, (int) $id, $stok, 'koreksi', null, 'Stok awal');
        }
        $db->transCommit();

        return redirect()->to('/owner/stok')->with('sukses', 'Bahan "' . $nama . '" ditambahkan.');
    }

    public function ubah(int $id)
    {
        $bahan = (new BahanBakuModel())->find($id);
        if ($bahan === null) {
            return redirect()->to('/owner/stok')->with('galat', 'Bahan tidak ditemukan.');
        }

        return view('owner/stok_form', ['bahan' => $bahan]);
    }

    /** Ubah stok hasil pengecekan fisik dan batas minimum (S-14). */
    public function perbarui(int $id)
    {
        $model = new BahanBakuModel();
        $bahan = $model->find($id);
        if ($bahan === null) {
            return redirect()->to('/owner/stok')->with('galat', 'Bahan tidak ditemukan.');
        }
        $galat = [];
        $stok = $this->angkaForm('stok', 'Stok baru', $galat, 0, 99999999);
        $batas = $this->angkaForm('batas_minimum', 'Batas minimum', $galat, 0, 99999999);
        if ($galat !== []) {
            return $this->kembaliDenganGalat($galat);
        }
        $db = Database::connect();
        $db->transBegin();
        $model->update($id, ['batas_minimum' => $batas]);
        $terkini = $db->query('SELECT stok FROM bahan_baku WHERE id_bahan = ? FOR UPDATE', [$id])->getRowArray()['stok'];
        if (round((float) $stok - (float) $terkini, 3) !== 0.0) {
            (new StokService())->ubah($db, $id, round((float) $stok - (float) $terkini, 3), 'koreksi', null, 'Ubah stok manual oleh owner');
        }
        $db->transCommit();
        $status = StatusStok::dari($stok, $batas);
        $pesan = 'Stok ' . $bahan['nama_bahan'] . ' menjadi ' . angka($stok) . ' ' . $bahan['satuan'] . '.';
        if ($status !== StatusStok::Aman) {
            $pesan .= ' Status: ' . $status->value . '.';
        }

        return redirect()->to('/owner/stok')->with('sukses', $pesan);
    }

    /** Riwayat perubahan stok satu bahan: pembelian, pesanan, pembatalan, dan koreksi manual. */
    public function riwayat(int $id)
    {
        $bahan = (new BahanBakuModel())->find($id);
        if ($bahan === null) {
            return redirect()->to('/owner/stok')->with('galat', 'Bahan tidak ditemukan.');
        }
        $mutasi = Database::connect()->query('SELECT m.*, p.kode_pesanan FROM mutasi_stok m
            LEFT JOIN pesanan p ON p.id_pesanan = m.id_pesanan
            WHERE m.id_bahan = ? ORDER BY m.id_mutasi DESC LIMIT 100', [$id])->getResultArray();

        return view('owner/stok_riwayat', compact('bahan', 'mutasi'));
    }
}
