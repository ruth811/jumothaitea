<?php

namespace App\Controllers\Owner;

use App\Controllers\BaseAplikasi;
use App\Enums\KategoriPengeluaran;
use App\Models\BahanBakuModel;
use App\Services\PengeluaranService;
use Config\Database;

/** Peran Owner: pencatatan pengeluaran termasuk pembelian bahan baku (FR-16, UC18, S-15). */
class PengeluaranController extends BaseAplikasi
{
    public function index()
    {
        $bulan = (string) $this->request->getGet('bulan');
        if (! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $bulan)) {
            $bulan = date('Y-m');
        }
        $awal = $bulan . '-01';
        $akhir = date('Y-m-d', strtotime($awal . ' +1 month'));

        $db = Database::connect();
        $riwayat = $db->query("SELECT p.*, b.nama_bahan, b.satuan, pb.jumlah
            FROM pengeluaran p
            LEFT JOIN pembelian_bahan pb ON pb.id_pengeluaran = p.id_pengeluaran
            LEFT JOIN bahan_baku b ON b.id_bahan = pb.id_bahan
            WHERE p.tanggal >= ? AND p.tanggal < ?
            ORDER BY p.tanggal DESC, p.id_pengeluaran DESC", [$awal, $akhir])->getResultArray();
        $total = array_sum(array_map(static fn ($r) => (float) $r['nominal'], $riwayat));

        return view('owner/pengeluaran', [
            'riwayat' => $riwayat,
            'total' => $total,
            'bulan' => $bulan,
            'bahan' => (new BahanBakuModel())->orderBy('nama_bahan')->findAll(),
        ]);
    }

    public function simpan()
    {
        $galat = [];
        $tanggal = (string) $this->request->getPost('tanggal');
        $t = \DateTime::createFromFormat('!Y-m-d', $tanggal);
        if ($t === false || $t->format('Y-m-d') !== $tanggal) {
            $galat['tanggal'] = 'Tanggal tidak valid.';
        } elseif ($tanggal > date('Y-m-d')) {
            $galat['tanggal'] = 'Tanggal tidak boleh melebihi hari ini.';
        }
        $kategori = KategoriPengeluaran::tryFrom((string) $this->request->getPost('kategori'));
        if ($kategori === null) {
            $galat['kategori'] = 'Pilih kategori pengeluaran.';
        }
        $keterangan = $this->teks('keterangan', 'Keterangan', 255, $galat, $kategori !== KategoriPengeluaran::BahanBaku);
        $nominal = $this->angkaForm('nominal', 'Nominal', $galat, 0, 999999999, true);

        $idBahan = null;
        $jumlah = null;
        if ($kategori === KategoriPengeluaran::BahanBaku) {
            $idBahan = (int) $this->request->getPost('id_bahan');
            if ((new BahanBakuModel())->find($idBahan) === null) {
                $galat['id_bahan'] = 'Pilih bahan yang dibeli.';
            }
            $jumlah = $this->angkaForm('jumlah_bahan', 'Jumlah dibeli', $galat, 0, 99999999, true);
        }
        if ($galat !== []) {
            return $this->kembaliDenganGalat($galat);
        }

        (new PengeluaranService())->catat((int) session()->get('id_pengguna'), $tanggal, $kategori, $keterangan, $nominal, $idBahan, $jumlah);
        $pesan = 'Pengeluaran ' . rupiah($nominal) . ' tercatat.';
        if ($idBahan !== null) {
            $b = (new BahanBakuModel())->find($idBahan);
            $pesan .= ' Stok ' . $b['nama_bahan'] . ' bertambah ' . angka($jumlah) . ' ' . $b['satuan'] . ' menjadi ' . angka($b['stok']) . ' ' . $b['satuan'] . '.';
        }

        return redirect()->to('/owner/pengeluaran?bulan=' . substr($tanggal, 0, 7))->with('sukses', $pesan);
    }
}
