<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Revisi dosen: resep menu dan pengurangan stok otomatis.
 * Aman dijalankan pada database lama (sudah ada data) maupun baru: memakai IF NOT EXISTS.
 */
class TambahResepDanMutasiStok extends Migration
{
    public function up()
    {
        $this->db->query('ALTER TABLE bahan_baku ALTER COLUMN stok TYPE NUMERIC(12,3)');
        $this->db->query('ALTER TABLE bahan_baku ALTER COLUMN batas_minimum TYPE NUMERIC(12,3)');
        $this->db->query('CREATE TABLE IF NOT EXISTS resep_menu (
            id_resep SERIAL PRIMARY KEY,
            id_menu  INT NOT NULL REFERENCES menu (id_menu) ON DELETE CASCADE,
            id_bahan INT NOT NULL REFERENCES bahan_baku (id_bahan),
            takaran  NUMERIC(10,3) NOT NULL CHECK (takaran > 0),
            CONSTRAINT uq_resep_menu_bahan UNIQUE (id_menu, id_bahan)
        )');
        $this->db->query("CREATE TABLE IF NOT EXISTS mutasi_stok (
            id_mutasi    SERIAL PRIMARY KEY,
            id_bahan     INT NOT NULL REFERENCES bahan_baku (id_bahan),
            id_pesanan   INT REFERENCES pesanan (id_pesanan) ON DELETE SET NULL,
            jenis        VARCHAR(15)   NOT NULL CHECK (jenis IN ('pembelian','pesanan','pembatalan','ubah pesanan','koreksi')),
            jumlah       NUMERIC(12,3) NOT NULL,
            stok_setelah NUMERIC(12,3) NOT NULL,
            keterangan   VARCHAR(255),
            waktu        TIMESTAMP     NOT NULL
        )");
        $this->db->query('CREATE INDEX IF NOT EXISTS idx_mutasi_bahan ON mutasi_stok (id_bahan, waktu)');
        $this->db->query('CREATE INDEX IF NOT EXISTS idx_mutasi_pesanan ON mutasi_stok (id_pesanan)');
    }

    public function down()
    {
        $this->db->query('DROP TABLE IF EXISTS mutasi_stok');
        $this->db->query('DROP TABLE IF EXISTS resep_menu');
    }
}
