<?php

namespace App\Controllers\Owner;

use App\Controllers\BaseAplikasi;
use App\Models\KategoriMenuModel;
use App\Models\MenuModel;
use App\Services\ResepService;
use Config\Database;

/**
 * Peran Owner: kelola menu dan kategori (FR-10, UC11, S-09 sampai S-11).
 * Menu yang pernah dipesan tidak dihapus agar riwayat pesanan dan laporan tetap utuh; cukup tandai tidak tersedia.
 */
class MenuController extends BaseAplikasi
{
    public function index()
    {
        $db = Database::connect();
        $tab = in_array($this->request->getGet('tab'), ['kategori', 'kemasan'], true) ? $this->request->getGet('tab') : 'menu';
        $kategori = $db->query('SELECT k.*, COUNT(m.id_menu) AS jumlah_menu FROM kategori_menu k
            LEFT JOIN menu m ON m.id_kategori = k.id_kategori GROUP BY k.id_kategori ORDER BY k.id_kategori')->getResultArray();

        $filter = (int) $this->request->getGet('kategori');
        $q = $db->table('menu m')->select('m.*, k.nama_kategori, (SELECT COUNT(*) FROM resep_menu r WHERE r.id_menu = m.id_menu AND NOT r.untuk_bawa) AS jumlah_bahan, (SELECT COUNT(*) FROM resep_menu r WHERE r.id_menu = m.id_menu AND r.untuk_bawa) AS jumlah_kemasan')->join('kategori_menu k', 'k.id_kategori = m.id_kategori');
        if ($filter > 0) {
            $q->where('m.id_kategori', $filter);
        }
        $menu = $q->orderBy('k.id_kategori')->orderBy('m.nama_menu')->get()->getResultArray();

        $data = compact('tab', 'kategori', 'menu', 'filter');
        if ($tab === 'kemasan') {
            $data['bahan'] = $db->query("SELECT * FROM bahan_baku ORDER BY satuan <> 'pcs', nama_bahan")->getResultArray();
            $data['kemasanPesanan'] = $db->query('SELECT k.id_bahan, k.jumlah, b.nama_bahan, b.satuan, b.stok FROM kemasan_pesanan k JOIN bahan_baku b USING (id_bahan) ORDER BY b.nama_bahan')->getResultArray();
            $data['kemasanMenu'] = $db->query("SELECT m.id_menu, m.nama_menu, STRING_AGG(b.nama_bahan || ' ' || TRIM(TRAILING '.' FROM TRIM(TRAILING '0' FROM r.takaran::text)), ', ' ORDER BY r.id_resep) AS kemasan
                FROM menu m LEFT JOIN resep_menu r ON r.id_menu = m.id_menu AND r.untuk_bawa LEFT JOIN bahan_baku b ON b.id_bahan = r.id_bahan
                GROUP BY m.id_menu, m.nama_menu, m.id_kategori ORDER BY m.id_kategori, m.nama_menu")->getResultArray();
        }

        return view('owner/menu', $data);
    }

    /** Kemasan per pesanan bawa pulang (kantong plastik), dari tab "Kemasan bawa pulang" di Kelola menu. */
    public function simpanKemasanPesanan()
    {
        try {
            $n = (new ResepService())->simpanKemasanPesanan((array) $this->request->getPost('kp_id'), (array) $this->request->getPost('kp_jumlah'));
        } catch (\DomainException $e) {
            return redirect()->to('/owner/menu?tab=kemasan')->with('galat', $e->getMessage());
        }

        return redirect()->to('/owner/menu?tab=kemasan')->with('sukses', $n === 0
            ? 'Kemasan per pesanan dikosongkan. Pesanan bawa pulang hanya memakai kemasan dari resep tiap menu.'
            : 'Kemasan per pesanan disimpan (' . $n . ' barang). Berlaku untuk pesanan takeaway/delivery berikutnya.');
    }

    public function baru()
    {
        return view('owner/menu_form', ['menu' => null, 'kategori' => (new KategoriMenuModel())->orderBy('id_kategori')->findAll()]);
    }

    public function ubah(int $id)
    {
        $menu = (new MenuModel())->find($id);
        if ($menu === null) {
            return redirect()->to('/owner/menu')->with('galat', 'Menu tidak ditemukan.');
        }

        return view('owner/menu_form', ['menu' => $menu, 'kategori' => (new KategoriMenuModel())->orderBy('id_kategori')->findAll()]);
    }

    public function simpan()
    {
        [$data, $galat] = $this->bacaMenu(null);
        if ($galat !== []) {
            return $this->kembaliDenganGalat($galat);
        }
        (new MenuModel())->insert($data);

        return redirect()->to('/owner/menu')->with('sukses', 'Menu "' . $data['nama_menu'] . '" ditambahkan.');
    }

    public function perbarui(int $id)
    {
        $model = new MenuModel();
        if ($model->find($id) === null) {
            return redirect()->to('/owner/menu')->with('galat', 'Menu tidak ditemukan.');
        }
        [$data, $galat] = $this->bacaMenu($id);
        if ($galat !== []) {
            return $this->kembaliDenganGalat($galat);
        }
        $model->update($id, $data);

        return redirect()->to('/owner/menu')->with('sukses', 'Menu "' . $data['nama_menu'] . '" diperbarui. Harga baru berlaku untuk pesanan berikutnya.');
    }

    /** Toggle tersedia/tidak tersedia. Menu tidak tersedia tidak tampil di halaman pelanggan dan form waiter. */
    public function tersedia(int $id)
    {
        $model = new MenuModel();
        $menu = $model->find($id);
        if ($menu === null) {
            return redirect()->to('/owner/menu')->with('galat', 'Menu tidak ditemukan.');
        }
        $baru = ! pg_bool($menu['tersedia']);
        $model->update($id, ['tersedia' => $baru ? 't' : 'f']);

        return redirect()->back()->with('sukses', '"' . $menu['nama_menu'] . '" sekarang ' . ($baru ? 'tersedia.' : 'tidak tersedia.'));
    }

    public function hapus(int $id)
    {
        $db = Database::connect();
        $menu = (new MenuModel())->find($id);
        if ($menu === null) {
            return redirect()->to('/owner/menu')->with('galat', 'Menu tidak ditemukan.');
        }
        if ($db->table('detail_pesanan')->where('id_menu', $id)->countAllResults() > 0) {
            return redirect()->back()->with('galat', 'Menu "' . $menu['nama_menu'] . '" sudah pernah dipesan sehingga tidak dapat dihapus. Tandai "tidak tersedia" agar tidak tampil lagi.');
        }
        (new MenuModel())->delete($id);

        return redirect()->back()->with('sukses', 'Menu "' . $menu['nama_menu'] . '" dihapus.');
    }

    public function simpanKategori()
    {
        $galat = [];
        $nama = $this->teks('nama_kategori', 'Nama kategori', 50, $galat);
        if ($nama !== null && ! isset($galat['nama_kategori']) && $this->kategoriSudahAda($nama, null)) {
            $galat['nama_kategori'] = 'Kategori "' . $nama . '" sudah ada.';
        }
        if ($galat !== []) {
            return redirect()->to('/owner/menu?tab=kategori')->withInput()->with('errors', $galat);
        }
        (new KategoriMenuModel())->insert(['nama_kategori' => $nama]);

        return redirect()->to('/owner/menu?tab=kategori')->with('sukses', 'Kategori "' . $nama . '" ditambahkan.');
    }

    public function ubahKategori(int $id)
    {
        $model = new KategoriMenuModel();
        if ($model->find($id) === null) {
            return redirect()->to('/owner/menu?tab=kategori')->with('galat', 'Kategori tidak ditemukan.');
        }
        $galat = [];
        $nama = $this->teks('nama_kategori', 'Nama kategori', 50, $galat);
        if ($nama !== null && ! isset($galat['nama_kategori']) && $this->kategoriSudahAda($nama, $id)) {
            $galat['nama_kategori'] = 'Kategori "' . $nama . '" sudah ada.';
        }
        if ($galat !== []) {
            return redirect()->to('/owner/menu?tab=kategori')->with('galat', reset($galat));
        }
        $model->update($id, ['nama_kategori' => $nama]);

        return redirect()->to('/owner/menu?tab=kategori')->with('sukses', 'Nama kategori diperbarui.');
    }

    public function hapusKategori(int $id)
    {
        $model = new KategoriMenuModel();
        $k = $model->find($id);
        if ($k === null) {
            return redirect()->to('/owner/menu?tab=kategori')->with('galat', 'Kategori tidak ditemukan.');
        }
        if ((new MenuModel())->where('id_kategori', $id)->countAllResults() > 0) {
            return redirect()->to('/owner/menu?tab=kategori')->with('galat', 'Kategori "' . $k['nama_kategori'] . '" masih berisi menu. Pindahkan atau hapus menunya terlebih dahulu.');
        }
        $model->delete($id);

        return redirect()->to('/owner/menu?tab=kategori')->with('sukses', 'Kategori "' . $k['nama_kategori'] . '" dihapus.');
    }

    /** @return array{0: array, 1: array} */
    private function bacaMenu(?int $id): array
    {
        $galat = [];
        $nama = $this->teks('nama_menu', 'Nama menu', 100, $galat);
        $harga = $this->angkaForm('harga', 'Harga', $galat, 0, 10000000, true);
        $idKategori = (int) $this->request->getPost('id_kategori');
        if ((new KategoriMenuModel())->find($idKategori) === null) {
            $galat['id_kategori'] = 'Pilih kategori.';
        }
        if ($harga !== null && ! isset($galat['harga']) && floor($harga) != $harga) {
            $galat['harga'] = 'Harga harus bilangan bulat rupiah.';
        }
        if ($nama !== null && ! isset($galat['nama_menu'])) {
            $q = (new MenuModel())->where('LOWER(nama_menu)', mb_strtolower($nama));
            if ($id !== null) {
                $q->where('id_menu !=', $id);
            }
            if ($q->countAllResults() > 0) {
                $galat['nama_menu'] = 'Menu "' . $nama . '" sudah ada.';
            }
        }

        return [[
            'nama_menu' => $nama,
            'id_kategori' => $idKategori,
            'harga' => $harga,
            'tersedia' => $this->request->getPost('tersedia') ? 't' : 'f',
        ], $galat];
    }

    private function kategoriSudahAda(string $nama, ?int $kecuali): bool
    {
        $q = (new KategoriMenuModel())->where('LOWER(nama_kategori)', mb_strtolower($nama));
        if ($kecuali !== null) {
            $q->where('id_kategori !=', $kecuali);
        }

        return $q->countAllResults() > 0;
    }

    /** Halaman Atur resep: bahan dan takaran per 1 porsi menu (dasar pengurangan stok otomatis). */
    public function resep(int $id)
    {
        $menu = (new MenuModel())->find($id);
        if ($menu === null) {
            return redirect()->to('/owner/menu')->with('galat', 'Menu tidak ditemukan.');
        }
        $db = Database::connect();
        $bahan = $db->table('bahan_baku')->orderBy('nama_bahan')->get()->getResultArray();
        $resep = $db->query('SELECT id_bahan, takaran FROM resep_menu WHERE id_menu = ? AND NOT untuk_bawa ORDER BY id_resep', [$id])->getResultArray();
        $kemasan = $db->query('SELECT id_bahan, takaran FROM resep_menu WHERE id_menu = ? AND untuk_bawa ORDER BY id_resep', [$id])->getResultArray();

        return view('owner/menu_resep', compact('menu', 'bahan', 'resep', 'kemasan'));
    }

    public function simpanResep(int $id)
    {
        $menu = (new MenuModel())->find($id);
        if ($menu === null) {
            return redirect()->to('/owner/menu')->with('galat', 'Menu tidak ditemukan.');
        }
        $idBahan = (array) $this->request->getPost('id_bahan');
        $takaran = (array) $this->request->getPost('takaran');
        try {
            $jumlah = (new ResepService())->simpan(
                $id,
                $idBahan,
                $takaran,
                (array) $this->request->getPost('kemasan_id'),
                (array) $this->request->getPost('kemasan_takaran'),
            );
        } catch (\DomainException $e) {
            return redirect()->back()->withInput()->with('galat', $e->getMessage());
        }

        return redirect()->to('/owner/menu')->with('sukses', $jumlah === 0
            ? 'Resep "' . $menu['nama_menu'] . '" dikosongkan. Menu ini tidak mengurangi stok.'
            : 'Resep "' . $menu['nama_menu'] . '" disimpan (' . $jumlah . ' bahan & kemasan). Berlaku untuk pesanan berikutnya.');
    }
}
