<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Membuat 9 tabel Jumothaitea (ERD SRS v2.0). Isi skema diambil dari app/Database/skema_pg.sql,
 * berkas yang sama dengan yang dapat dijalankan manual lewat pgAdmin (Query Tool).
 */
class BuatSkemaJumothaitea extends Migration
{
    public function up()
    {
        foreach (bagi_pernyataan_sql(file_get_contents(APPPATH . 'Database/skema_pg.sql')) as $sql) {
            $this->db->query($sql);
        }
    }

    public function down()
    {
        foreach (['pembelian_bahan', 'pengeluaran', 'bahan_baku', 'pembayaran', 'detail_pesanan', 'pesanan', 'menu', 'kategori_menu', 'pengguna'] as $tabel) {
            $this->db->query("DROP TABLE IF EXISTS {$tabel} CASCADE");
        }
    }
}
