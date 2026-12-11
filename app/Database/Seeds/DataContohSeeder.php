<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Data contoh dari prototipe Minggu 2: 3 pengguna, 4 kategori, 12 menu, 8 bahan, 3 pengeluaran, ditambah resep contoh (ResepContohSeeder).
 * Jalankan: php spark db:seed DataContohSeeder
 */
class DataContohSeeder extends Seeder
{
    public function run()
    {
        foreach (bagi_pernyataan_sql(file_get_contents(APPPATH . 'Database/data_contoh_pg.sql')) as $sql) {
            $this->db->query($sql);
        }
        $this->call('ResepContohSeeder');
        $this->call('KemasanContohSeeder'); // kemasan takeaway/delivery
    }
}
