<?php

namespace App\Models;

use CodeIgniter\Model;

class PenggunaModel extends Model
{
    protected $table = 'pengguna';
    protected $primaryKey = 'id_pengguna';
    protected $returnType = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = ['nama', 'username', 'kata_sandi_hash', 'peran', 'aktif'];
}
