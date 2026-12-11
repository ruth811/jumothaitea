<?php

namespace App\Database\Seeds;

use App\Enums\JenisPesanan;
use App\Enums\KategoriPengeluaran;
use App\Enums\MetodePembayaran;
use App\Enums\PlatformDelivery;
use App\Enums\StatusPesanan;
use App\Services\PembayaranService;
use App\Services\PengeluaranService;
use App\Services\KodePesananGenerator;
use App\Services\PesananService;
use CodeIgniter\Database\Seeder;

/**
 * DATA CONTOH untuk demo laporan: sekitar 130 pesanan selama 14 hari terakhir (termasuk hari ini),
 * dibuat lewat service aplikasi (jadi stok bahan dan kemasan ikut berkurang sesuai resep),
 * lalu waktunya dimundurkan ke tanggal masing-masing. Ditambah belanja bahan dan pengeluaran operasional.
 *
 * Semua angka di sini ACAK/CONTOH, bukan data penjualan asli Jumothaitea.
 * Jalankan HANYA di database demo:  php spark db:seed PesananContohSeeder
 * Jangan dijalankan di database uji (tests/bb), karena angka laporan pada uji otomatis akan berubah.
 */
class PesananContohSeeder extends Seeder
{
    private const HARI = 14;

    /** Harga beli contoh per satuan bahan (Rp), untuk mencatat belanja bahan. */
    private const HARGA = [
        'Susu UHT' => 18000, 'Teh Thai' => 120, 'Mie kuning' => 16000, 'Matcha bubuk' => 450, 'Gula pasir' => 17000,
        'Kopi bubuk' => 140000, 'Cokelat' => 60000, 'Kentang beku' => 32000, 'Pisang' => 14000, 'Bumbu nasi goreng' => 3500,
        'Tepung terigu' => 12000, 'Telur' => 2000, 'Minyak goreng' => 18000, 'Beras' => 14000, 'Buah campur' => 25000,
        'Susu kental manis' => 30, 'Es batu' => 3000, 'Bumbu mie goreng' => 3000, 'Jelly' => 40000,
    ];

    public function run()
    {
        mt_srand(20261211); // hasil sama setiap dijalankan pada database yang sama
        $db = $this->db;
        $idOwner = (int) $db->query("SELECT id_pengguna FROM pengguna WHERE peran = 'owner' AND aktif ORDER BY id_pengguna LIMIT 1")->getRow()->id_pengguna;
        $idWaiter = (int) $db->query("SELECT id_pengguna FROM pengguna WHERE peran = 'waiter' AND aktif ORDER BY id_pengguna LIMIT 1")->getRow()->id_pengguna;
        $menu = $db->query('SELECT id_menu, nama_menu FROM menu WHERE tersedia ORDER BY id_menu')->getResultArray();
        if ($menu === [] || $idOwner === 0 || $idWaiter === 0) {
            echo "Data dasar belum ada. Jalankan dulu: php spark db:seed DataContohSeeder\n";

            return;
        }

        // Bobot menu: minuman andalan lebih sering dipesan.
        $bobotMenu = ['Jumo Thai Tea' => 9, 'Caffe Latte' => 7, 'Spanish Latte' => 5, 'Kopi Sanger' => 4, 'Matcha Latte' => 4, 'Cappuccino' => 4,
            'Nasi Goreng Special' => 5, 'Mie Goreng Spesial' => 4, 'Kentang Goreng' => 4, 'Pisang Goreng' => 3, 'Pisang Coklat' => 3,
            'Es Teller Jelly' => 3, 'Es Buah Jadul' => 3];
        $daftarMenu = [];
        foreach ($menu as $m) {
            $daftarMenu[(int) $m['id_menu']] = $bobotMenu[$m['nama_menu']] ?? 2;
        }

        // 1) Rencana pesanan per hari.
        $rencana = [];
        $sekarang = time();
        for ($h = self::HARI - 1; $h >= 0; $h--) {
            $tanggal = date('Y-m-d', strtotime("-{$h} days", $sekarang));
            $akhirPekan = in_array((int) date('N', strtotime($tanggal)), [6, 7], true);
            $n = mt_rand(7, 10) + ($akhirPekan ? mt_rand(3, 5) : 0);
            $waktu = [];
            for ($i = 0; $i < $n; $i++) {
                $t = strtotime($tanggal . ' ' . sprintf('%02d:%02d:%02d', $this->jamAcak(), mt_rand(0, 59), mt_rand(0, 59)));
                if ($t < $sekarang - 600) {
                    $waktu[] = $t; // pesanan hari ini hanya sampai 10 menit yang lalu
                }
            }
            sort($waktu);
            foreach ($waktu as $t) {
                $rencana[] = ['waktu' => $t] + $this->pesananAcak($daftarMenu);
            }
        }

        // 2) Belanja bahan: hari pertama dan pertengahan periode, cukup untuk seluruh rencana + batas minimum.
        $this->belanjaBahan($idOwner, $rencana);
        $this->pengeluaranOperasional($idOwner);

        // 3) Buat pesanan lewat service, bayar, selesaikan, lalu mundurkan waktunya.
        $pesananSvc = new PesananService();
        $bayarSvc = new PembayaranService();
        $dibuat = 0;
        $idBaru = [];
        foreach ($rencana as $r) {
            $jenis = JenisPesanan::from($r['jenis']);
            if ($r['mandiri']) {
                $p = $pesananSvc->buatMandiri($jenis, $jenis === JenisPesanan::DineIn ? (string) mt_rand(1, 12) : null, $r['items'], MetodePembayaran::Tunai);
                $id = (int) $p['id_pesanan'];
                $total = (float) $p['total'];
            } else {
                $platform = $jenis === JenisPesanan::Delivery ? PlatformDelivery::cases()[mt_rand(0, 2)] : null;
                $p = $pesananSvc->buatDariWaiter($idWaiter, $jenis, $jenis === JenisPesanan::DineIn ? (string) mt_rand(1, 12) : null, $platform, $r['items']);
                $id = (int) $p['id_pesanan'];
                $total = (float) $p['total'];
            }

            $tLunas = $r['waktu'] + mt_rand(60, 420);
            if ($r['batal']) {
                $pesananSvc->batalkan($id);
                $tLunas = null;
            } else {
                $metode = MetodePembayaran::from($r['metode']);
                $uang = $metode === MetodePembayaran::Tunai ? $this->uangTunai($total) : null;
                $bayarSvc->catat($id, $idOwner, $metode, $uang, true);
                $pesananSvc->ubahStatus($id, StatusPesanan::Diproses);
                $pesananSvc->ubahStatus($id, StatusPesanan::Selesai);
            }

            $db->query('UPDATE pesanan SET waktu_dibuat = ? WHERE id_pesanan = ?', [date('Y-m-d H:i:s', $r['waktu']), $id]);
            $db->query('UPDATE mutasi_stok SET waktu = ? WHERE id_pesanan = ?', [date('Y-m-d H:i:s', $r['waktu']), $id]);
            if ($tLunas !== null) {
                $db->query('UPDATE pembayaran SET waktu_lunas = ? WHERE id_pesanan = ?', [date('Y-m-d H:i:s', min($tLunas, $sekarang)), $id]);
            }
            $idBaru[] = $id;
            $dibuat++;
        }
        $this->urutkanKode($idBaru);

        $lunas = count(array_filter($rencana, static fn ($r) => ! $r['batal']));
        echo "Pesanan contoh dibuat: {$dibuat} (lunas {$lunas}, dibatalkan " . ($dibuat - $lunas) . ') selama ' . self::HARI . " hari terakhir.\n";
    }

    /**
     * Kode pesanan dibuat saat seeder berjalan (semuanya "hari ini"), jadi diberi ulang nomor urut harian
     * sesuai tanggal yang sudah dimundurkan: A001, A002, ... per hari (format SRS 7.6).
     */
    private function urutkanKode(array $idBaru): void
    {
        if ($idBaru === []) {
            return;
        }
        $db = $this->db;
        $baris = $db->query('SELECT id_pesanan, kode_pesanan, waktu_dibuat::date AS hari FROM pesanan WHERE id_pesanan IN (' . implode(',', array_map('intval', $idBaru)) . ') ORDER BY waktu_dibuat, id_pesanan')->getResultArray();
        $urut = [];
        foreach ($baris as $p) {
            if (! isset($urut[$p['hari']])) {
                $urut[$p['hari']] = (int) $db->query('SELECT COUNT(*) AS n FROM pesanan WHERE waktu_dibuat::date = ? AND id_pesanan NOT IN (' . implode(',', array_map('intval', $idBaru)) . ')', [$p['hari']])->getRow()->n;
            }
            $urut[$p['hari']]++;
            $akhiran = substr($p['kode_pesanan'], -3);
            do {
                $kode = sprintf('A%03d-%s', $urut[$p['hari']], $akhiran);
                $akhiran = KodePesananGenerator::acak();
            } while ((int) $db->query('SELECT COUNT(*) AS n FROM pesanan WHERE kode_pesanan = ? AND id_pesanan <> ?', [$kode, $p['id_pesanan']])->getRow()->n > 0);
            $db->query('UPDATE pesanan SET kode_pesanan = ? WHERE id_pesanan = ?', [$kode, $p['id_pesanan']]);
        }
    }

    /** Jam ramai: siang (11–13) dan sore (15–19). */
    private function jamAcak(): int
    {
        $bobot = [9 => 2, 10 => 3, 11 => 5, 12 => 7, 13 => 6, 14 => 4, 15 => 5, 16 => 7, 17 => 7, 18 => 6, 19 => 5, 20 => 3, 21 => 2];

        return $this->pilihBerbobot($bobot);
    }

    private function pesananAcak(array $daftarMenu): array
    {
        $acak = mt_rand(1, 100);
        $jenis = $acak <= 50 ? 'dine-in' : ($acak <= 82 ? 'takeaway' : 'delivery');
        $mandiri = $jenis !== 'delivery' && mt_rand(1, 100) <= 15;

        $items = [];
        $nItem = $this->pilihBerbobot([1 => 5, 2 => 4, 3 => 2]);
        while (count($items) < $nItem) {
            $id = $this->pilihBerbobot($daftarMenu);
            $items[$id] = $this->pilihBerbobot([1 => 7, 2 => 3]);
        }

        if ($jenis === 'delivery') {
            $metode = 'platform';
        } elseif ($mandiri) {
            $metode = 'tunai';
        } else {
            $metode = $this->pilihBerbobot(['tunai' => 5, 'QRIS' => 4, 'transfer' => 1]);
        }

        return ['jenis' => $jenis, 'mandiri' => $mandiri, 'items' => $items, 'metode' => $metode, 'batal' => ! $mandiri && mt_rand(1, 100) <= 4];
    }

    private function pilihBerbobot(array $bobot): int|string
    {
        $r = mt_rand(1, array_sum($bobot));
        foreach ($bobot as $k => $b) {
            $r -= $b;
            if ($r <= 0) {
                return $k;
            }
        }

        return array_key_last($bobot);
    }

    /** Uang tunai yang diterima: dibulatkan ke pecahan 5.000 / 10.000 / 50.000 / 100.000 terdekat ke atas. */
    private function uangTunai(float $total): float
    {
        $pecahan = [5000, 10000, 50000, 100000][mt_rand(0, 3)];

        return ceil($total / $pecahan) * $pecahan;
    }

    private function belanjaBahan(int $idOwner, array $rencana): void
    {
        $db = $this->db;
        // Kebutuhan bahan dari seluruh rencana (kemasan hanya untuk takeaway/delivery).
        $resep = $db->query('SELECT r.id_menu, r.id_bahan, r.takaran, r.untuk_bawa FROM resep_menu r')->getResultArray();
        $butuh = [];
        $perPesanan = $db->query('SELECT id_bahan, jumlah FROM kemasan_pesanan')->getResultArray();
        foreach ($rencana as $p) {
            if ($p['jenis'] !== 'dine-in') {
                foreach ($perPesanan as $k) {
                    $butuh[(int) $k['id_bahan']] = ($butuh[(int) $k['id_bahan']] ?? 0) + (float) $k['jumlah'];
                }
            }
            foreach ($resep as $r) {
                if (! isset($p['items'][(int) $r['id_menu']])) {
                    continue;
                }
                $bawa = $r['untuk_bawa'] === true || $r['untuk_bawa'] === 't';
                if ($bawa && $p['jenis'] === 'dine-in') {
                    continue;
                }
                $butuh[(int) $r['id_bahan']] = ($butuh[(int) $r['id_bahan']] ?? 0) + (float) $r['takaran'] * $p['items'][(int) $r['id_menu']];
            }
        }

        $tanggal = [date('Y-m-d', strtotime('-' . (self::HARI - 1) . ' days')), date('Y-m-d', strtotime('-' . intdiv(self::HARI, 2) . ' days'))];
        foreach ($db->query('SELECT * FROM bahan_baku ORDER BY id_bahan')->getResultArray() as $b) {
            $kurang = ($butuh[(int) $b['id_bahan']] ?? 0) + (float) $b['batas_minimum'] * 1.5 - (float) $b['stok'];
            if ($kurang <= 0) {
                continue;
            }
            $kemasan = $b['satuan'] === 'pcs';
            $bulat = $kemasan ? 50 : (in_array($b['satuan'], ['gram'], true) ? 100 : 1);
            $per = max($bulat, ceil($kurang / 2 / $bulat) * $bulat);
            $harga = self::HARGA[$b['nama_bahan']] ?? ($kemasan ? 600 : 10000);
            foreach ($tanggal as $tgl) {
                $sebelum = (int) $db->query('SELECT COALESCE(MAX(id_mutasi),0) AS m FROM mutasi_stok')->getRow()->m;
                (new PengeluaranService())->catat($idOwner, $tgl, KategoriPengeluaran::BahanBaku, 'Belanja ' . $b['nama_bahan'] . ' ' . angka($per) . ' ' . $b['satuan'] . ' (contoh)', round($per * $harga, -2), (int) $b['id_bahan'], (float) $per);
                $db->query('UPDATE mutasi_stok SET waktu = ? WHERE id_mutasi > ?', [$tgl . ' 08:30:00', $sebelum]);
            }
        }
    }

    private function pengeluaranOperasional(int $idOwner): void
    {
        $svc = new PengeluaranService();
        for ($h = self::HARI - 1; $h >= 0; $h -= 7) {
            $tgl = date('Y-m-d', strtotime("-{$h} days"));
            $svc->catat($idOwner, $tgl, KategoriPengeluaran::Operasional, 'Gas LPG 2 tabung (contoh)', 46000);
            $svc->catat($idOwner, $tgl, KategoriPengeluaran::Lainnya, 'Sabun cuci & tisu (contoh)', 35000);
        }
        $svc->catat($idOwner, date('Y-m-d', strtotime('-' . (self::HARI - 2) . ' days')), KategoriPengeluaran::Operasional, 'Token listrik (contoh)', 200000);
    }
}
