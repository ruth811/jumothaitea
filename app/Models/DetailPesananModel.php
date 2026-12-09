<?php

namespace App\Models;

use CodeIgniter\Model;

class DetailPesananModel extends Model
{
    protected $table = 'detail_pesanan';
    protected $primaryKey = 'id_detail';
    protected $returnType = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = ['id_pesanan', 'id_menu', 'jumlah', 'harga_satuan', 'subtotal'];
}
