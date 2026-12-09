<?php

namespace App\Models;

use CodeIgniter\Model;

class MenuModel extends Model
{
    protected $table = 'menu';
    protected $primaryKey = 'id_menu';
    protected $returnType = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = ['id_kategori', 'nama_menu', 'harga', 'tersedia'];

    /** ambilMenuTersedia() pada class diagram. Memakai literal TRUE agar aman di PostgreSQL. */
    public function tersedia(): static
    {
        return $this->where('tersedia = TRUE', null, false);
    }

    /**
     * Menu tersedia dikelompokkan per kategori:
     * [['id_kategori' => 1, 'nama_kategori' => 'Minuman', 'menu' => [...]], ...] (kategori kosong dibuang).
     */
    public function daftarPerKategori(): array
    {
        $kategori = (new KategoriMenuModel())->orderBy('id_kategori')->findAll();
        $menu = $this->tersedia()->orderBy('nama_menu')->findAll();

        foreach ($kategori as &$k) {
            $k['menu'] = array_values(array_filter($menu, static fn ($m) => (int) $m['id_kategori'] === (int) $k['id_kategori']));
        }
        unset($k);

        return array_values(array_filter($kategori, static fn ($k) => $k['menu'] !== []));
    }
}
