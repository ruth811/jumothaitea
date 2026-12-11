<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Kemasan bawa pulang: baris resep bertanda untuk_bawa = TRUE (cup, tutup, pipet, sedotan, box, sendok)
 * hanya mengurangi stok bila pesanan takeaway atau delivery. Aman untuk database lama maupun baru.
 */
class TambahKemasanResep extends Migration
{
    public function up()
    {
        $this->db->query('ALTER TABLE resep_menu ADD COLUMN IF NOT EXISTS untuk_bawa BOOLEAN NOT NULL DEFAULT FALSE');
    }

    public function down()
    {
        $this->db->query('ALTER TABLE resep_menu DROP COLUMN IF EXISTS untuk_bawa');
    }
}
