<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Resep contoh untuk 12 menu beserta bahan tambahan yang dibutuhkan. Takaran adalah angka contoh.
 * Untuk database lama: php spark migrate, lalu php spark db:seed ResepContohSeeder. Aman dijalankan berulang.
 */
class ResepContohSeeder extends Seeder
{
    public function run()
    {
        foreach (bagi_pernyataan_sql(file_get_contents(APPPATH . 'Database/resep_contoh_pg.sql')) as $sql) {
            $this->db->query($sql);
        }
        // Naikkan stok contoh yang masih di bawah batas minimum (tidak pernah menurunkan stok).
        $this->db->query("UPDATE bahan_baku b SET stok = v.stok FROM (VALUES ('Teh Thai',1000),('Mie kuning',5),('Matcha bubuk',500),('Cokelat',3),('Kopi bubuk',3)) AS v(nama,stok) WHERE b.nama_bahan = v.nama AND b.stok < v.stok AND b.stok <= b.batas_minimum");
    }
}
