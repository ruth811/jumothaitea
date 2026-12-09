<?php

namespace App\Models;

use CodeIgniter\Model;

class PengeluaranModel extends Model
{
    protected $table = 'pengeluaran';
    protected $primaryKey = 'id_pengeluaran';
    protected $returnType = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = ['id_pengguna', 'tanggal', 'kategori', 'keterangan', 'nominal'];
}
