<?php

namespace App\Models;

use CodeIgniter\Model;

class PesananModel extends Model
{
    protected $table = 'pesanan';
    protected $primaryKey = 'id_pesanan';
    protected $returnType = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = [
        'kode_pesanan', 'id_pengguna', 'sumber', 'jenis_pesanan', 'nomor_meja',
        'platform', 'status', 'total', 'waktu_dibuat',
    ];

    /** Batasi ke pesanan yang dibuat hari ini. */
    public function hariIni(): static
    {
        [$awal, $akhir] = rentang_hari();

        return $this->where('waktu_dibuat >=', $awal)->where('waktu_dibuat <', $akhir);
    }

    /** Menambahkan kunci 'detail' (daftar item beserta nama menu) pada setiap pesanan. */
    public function denganDetail(array $pesanan): array
    {
        if ($pesanan === []) {
            return [];
        }

        $baris = $this->db->table('detail_pesanan d')
            ->select('d.id_pesanan, d.id_menu, d.jumlah, d.harga_satuan, d.subtotal, m.nama_menu')
            ->join('menu m', 'm.id_menu = d.id_menu')
            ->whereIn('d.id_pesanan', array_column($pesanan, 'id_pesanan'))
            ->orderBy('d.id_detail')
            ->get()->getResultArray();

        $perPesanan = [];
        foreach ($baris as $b) {
            $perPesanan[$b['id_pesanan']][] = $b;
        }
        foreach ($pesanan as &$p) {
            $p['detail'] = $perPesanan[$p['id_pesanan']] ?? [];
        }

        return $pesanan;
    }
}
