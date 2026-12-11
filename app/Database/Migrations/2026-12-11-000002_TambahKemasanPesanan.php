<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Kemasan per PESANAN bawa pulang (mis. 1 kantong plastik untuk setiap pesanan takeaway/delivery,
 * berapa pun jumlah itemnya). Dibuat terpisah agar database yang sudah menjalankan migrasi kemasan per porsi
 * tetap mendapat tabel ini. Aman untuk database lama maupun baru.
 */
class TambahKemasanPesanan extends Migration
{
    public function up()
    {
        $this->db->query('CREATE TABLE IF NOT EXISTS kemasan_pesanan (
            id_kemasan_pesanan SERIAL PRIMARY KEY,
            id_bahan INT NOT NULL UNIQUE REFERENCES bahan_baku (id_bahan),
            jumlah   NUMERIC(10,3) NOT NULL CHECK (jumlah > 0)
        )');
    }

    public function down()
    {
        $this->db->query('DROP TABLE IF EXISTS kemasan_pesanan');
    }
}
