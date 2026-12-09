<?php

namespace App\Models;

use CodeIgniter\Model;

class BahanBakuModel extends Model
{
    protected $table = 'bahan_baku';
    protected $primaryKey = 'id_bahan';
    protected $returnType = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = ['nama_bahan', 'satuan', 'stok', 'batas_minimum'];

    /** cekHampirHabis() pada class diagram. */
    public function statusStok(array $bahan): \App\Enums\StatusStok
    {
        return \App\Enums\StatusStok::dari($bahan['stok'], $bahan['batas_minimum']);
    }
}
