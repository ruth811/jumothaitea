<?php

namespace App\Models;

use CodeIgniter\Model;

class PembayaranModel extends Model
{
    protected $table = 'pembayaran';
    protected $primaryKey = 'id_pembayaran';
    protected $returnType = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = ['id_pesanan', 'id_pengguna', 'metode', 'jumlah_tagihan', 'uang_diterima', 'kembalian', 'status', 'waktu_lunas', 'batas_waktu_qris', 'id_transaksi_penyedia'];
}
