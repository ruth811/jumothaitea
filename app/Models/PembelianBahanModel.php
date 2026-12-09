<?php

namespace App\Models;

use CodeIgniter\Model;

class PembelianBahanModel extends Model
{
    protected $table = 'pembelian_bahan';
    protected $primaryKey = 'id_pembelian';
    protected $returnType = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = ['id_pengeluaran', 'id_bahan', 'jumlah'];
}
