<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Kemasan bawa pulang contoh (9 jenis, satuan pcs) dan resep kemasannya untuk tiap menu.
 * Untuk database lama: php spark migrate, lalu php spark db:seed KemasanContohSeeder. Aman dijalankan berulang.
 */
class KemasanContohSeeder extends Seeder
{
    public function run()
    {
        foreach (bagi_pernyataan_sql(file_get_contents(APPPATH . 'Database/kemasan_contoh_pg.sql')) as $sql) {
            $this->db->query($sql);
        }
    }
}
