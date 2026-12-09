<?php

namespace App\Services;

use App\Enums\JenisPesanan;
use App\Enums\MetodePembayaran;
use App\Enums\PlatformDelivery;
use App\Enums\StatusPembayaran;
use App\Enums\StatusPesanan;
use App\Enums\SumberPesanan;
use App\Libraries\QrisSimulator;
use App\Models\DetailPesananModel;
use App\Models\MenuModel;
use App\Models\PesananModel;
use CodeIgniter\Database\Exceptions\DatabaseException;
use Config\Database;
use DomainException;

/**
 * Logika bisnis pesanan:
 * - pesanan waiter (UC06, UC07, SQ1) dan perubahannya (UC08);
 * - pesanan mandiri pelanggan dengan QRIS atau tunai (UC03, UC04, SQ2);
 * - perubahan status oleh barista (UC10) dan pembatalan.
 */
class PesananService
{
    private PesananModel $pesanan;
    private DetailPesananModel $detail;
    private MenuModel $menu;

    public function __construct()
    {
        $this->pesanan = new PesananModel();
        $this->detail = new DetailPesananModel();
        $this->menu = new MenuModel();
    }

    /** @param array<int,int> $items peta id_menu => jumlah (jumlah > 0) */
    public function buatDariWaiter(int $idWaiter, JenisPesanan $jenis, ?string $nomorMeja, ?PlatformDelivery $platform, array $items): array
    {
        $daftarMenu = $this->menuTersedia($items);

        $db = Database::connect();
        $db->transBegin();
        try {
            $idPesanan = $this->simpanPesananBaru([
                'id_pengguna' => $idWaiter,
                'sumber' => SumberPesanan::Waiter->value,
                'jenis_pesanan' => $jenis->value,
                'nomor_meja' => $jenis === JenisPesanan::DineIn ? $nomorMeja : null,
                'platform' => $jenis === JenisPesanan::Delivery ? $platform?->value : null,
                'status' => StatusPesanan::Menunggu->value, // langsung masuk antrean barista
            ]);
            $this->simpanItem($idPesanan, $items, $daftarMenu);
            (new StokService())->sinkronkanPesanan($db, $idPesanan, true, 'pesanan'); // langsung masuk antrean: stok berkurang sesuai resep
            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            throw $e;
        }

        return $this->pesanan->denganDetail([$this->pesanan->find($idPesanan)])[0];
    }

    /**
     * Pesanan mandiri pelanggan (FR-03, FR-20). Status "menunggu pembayaran" dan pembayaran
     * "belum dikonfirmasi"; untuk QRIS dibuat tagihan berlaku 5 menit.
     */
    public function buatMandiri(JenisPesanan $jenis, ?string $nomorMeja, array $items, MetodePembayaran $metode): array
    {
        if (! in_array($jenis, [JenisPesanan::DineIn, JenisPesanan::Takeaway], true)) {
            throw new DomainException('Pesanan mandiri hanya dine-in atau takeaway.');
        }
        if (! in_array($metode, [MetodePembayaran::Qris, MetodePembayaran::Tunai], true)) {
            throw new DomainException('Pesanan mandiri hanya dapat dibayar dengan QRIS atau tunai.');
        }
        $daftarMenu = $this->menuTersedia($items);

        $db = Database::connect();
        $db->transBegin();
        try {
            $idPesanan = $this->simpanPesananBaru([
                'id_pengguna' => null,
                'sumber' => SumberPesanan::Mandiri->value,
                'jenis_pesanan' => $jenis->value,
                'nomor_meja' => $jenis === JenisPesanan::DineIn ? $nomorMeja : null,
                'platform' => null,
                'status' => StatusPesanan::MenungguPembayaran->value,
            ]);
            $total = $this->simpanItem($idPesanan, $items, $daftarMenu);
            $kode = $this->pesanan->find($idPesanan)['kode_pesanan'];

            $bayar = [
                'id_pesanan' => $idPesanan,
                'metode' => $metode->value,
                'jumlah_tagihan' => $total,
                'status' => StatusPembayaran::BelumDikonfirmasi->value,
            ];
            if ($metode === MetodePembayaran::Qris) {
                $tagihan = QrisSimulator::buatTagihan($kode, $total);
                $bayar['id_transaksi_penyedia'] = $tagihan['id_transaksi'];
                $bayar['batas_waktu_qris'] = $tagihan['batas_waktu'];
            }
            $db->table('pembayaran')->insert($bayar);
            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            throw $e;
        }

        return $this->pesanan->find($idPesanan);
    }

    /**
     * Waiter mengubah item atau jenis pesanan (FR-07, UC08). Hanya pesanan waiter yang masih
     * "menunggu" dan belum dibayar.
     */
    public function ubahDariWaiter(int $idPesanan, JenisPesanan $jenis, ?string $nomorMeja, ?PlatformDelivery $platform, array $items): array
    {
        $daftarMenu = $this->menuTersedia($items);

        $db = Database::connect();
        $db->transBegin();
        try {
            $p = $db->query('SELECT * FROM pesanan WHERE id_pesanan = ? FOR UPDATE', [$idPesanan])->getRowArray();
            if ($p === null) {
                throw new DomainException('Pesanan tidak ditemukan.');
            }
            $this->pastikanBisaDiubahWaiter($db, $p);

            $db->table('detail_pesanan')->where('id_pesanan', $idPesanan)->delete();
            $db->table('pesanan')->where('id_pesanan', $idPesanan)->update([
                'jenis_pesanan' => $jenis->value,
                'nomor_meja' => $jenis === JenisPesanan::DineIn ? $nomorMeja : null,
                'platform' => $jenis === JenisPesanan::Delivery ? $platform?->value : null,
            ]);
            $this->simpanItem($idPesanan, $items, $daftarMenu);
            (new StokService())->sinkronkanPesanan($db, $idPesanan, true, 'ubah pesanan'); // hanya selisih yang diubah
            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            throw $e;
        }

        return $this->pesanan->denganDetail([$this->pesanan->find($idPesanan)])[0];
    }

    /** Waiter hanya boleh membatalkan pesanan waiter yang masih "menunggu" (SRS 3.2). */
    public function batalkan(int $idPesanan): void
    {
        $db = Database::connect();
        $p = $this->ambil($idPesanan);
        $this->pastikanBisaDiubahWaiter($db, $p, 'dibatalkan');
        $this->ubahStatus($idPesanan, StatusPesanan::Dibatalkan);
    }

    /** Ubah status dengan pembaruan bersyarat (WHERE status = status lama) agar aman dari ubahan bersamaan. */
    public function ubahStatus(int $idPesanan, StatusPesanan $tujuan): void
    {
        $pesanan = $this->ambil($idPesanan);
        $sekarang = StatusPesanan::from($pesanan['status']);

        if (! $sekarang->bolehBerubahKe($tujuan)) {
            throw new DomainException(sprintf('Status tidak dapat berubah dari "%s" ke "%s".', $sekarang->value, $tujuan->value));
        }

        $db = Database::connect();
        $db->transBegin();
        try {
            $db->table('pesanan')->where('id_pesanan', $idPesanan)->where('status', $sekarang->value)->update(['status' => $tujuan->value]);

            if ($db->affectedRows() !== 1) {
                throw new DomainException('Status pesanan sudah berubah. Muat ulang halaman.');
            }
            if ($tujuan === StatusPesanan::Dibatalkan) {
                (new StokService())->sinkronkanPesanan($db, $idPesanan, false, 'pembatalan'); // stok dikembalikan
            }
            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            throw $e;
        }
    }

    public function ambil(int $idPesanan): array
    {
        $pesanan = $this->pesanan->find($idPesanan);
        if ($pesanan === null) {
            throw new DomainException('Pesanan tidak ditemukan.');
        }

        return $pesanan;
    }

    private function pastikanBisaDiubahWaiter($db, array $p, string $aksi = 'diubah'): void
    {
        if ($p['sumber'] !== SumberPesanan::Waiter->value) {
            throw new DomainException("Pesanan mandiri pelanggan tidak dapat {$aksi} oleh waiter.");
        }
        if ($p['status'] !== StatusPesanan::Menunggu->value) {
            throw new DomainException("Pesanan hanya dapat {$aksi} selama masih berstatus menunggu.");
        }
        if ($db->table('pembayaran')->where('id_pesanan', $p['id_pesanan'])->countAllResults() > 0) {
            throw new DomainException("Pesanan yang sudah memiliki catatan pembayaran tidak dapat {$aksi}.");
        }
    }

    /** @return array<int,array> menu tersedia yang dipesan, dikunci id_menu */
    private function menuTersedia(array $items): array
    {
        if ($items === []) {
            throw new DomainException('Pilih minimal satu menu.');
        }
        $daftar = [];
        foreach ($this->menu->tersedia()->whereIn('id_menu', array_keys($items))->findAll() as $m) {
            $daftar[(int) $m['id_menu']] = $m;
        }
        if (count($daftar) !== count($items)) {
            throw new DomainException('Ada menu yang tidak tersedia. Muat ulang halaman lalu pilih lagi.');
        }

        return $daftar;
    }

    /** Menyimpan rincian dan total (subtotal = jumlah x harga_satuan; total = jumlah subtotal). */
    private function simpanItem(int $idPesanan, array $items, array $daftarMenu): float
    {
        $totalSen = 0;
        foreach ($items as $idMenu => $jumlah) {
            $hargaSen = (int) round(((float) $daftarMenu[$idMenu]['harga']) * 100);
            $subtotalSen = $hargaSen * $jumlah;
            if ($this->detail->insert([
                'id_pesanan' => $idPesanan,
                'id_menu' => $idMenu,
                'jumlah' => $jumlah,
                'harga_satuan' => $hargaSen / 100, // salinan harga saat dipesan
                'subtotal' => $subtotalSen / 100,
            ]) === false) {
                throw new DomainException('Gagal menyimpan rincian pesanan.');
            }
            $totalSen += $subtotalSen;
        }
        Database::connect()->table('pesanan')->where('id_pesanan', $idPesanan)->update(['total' => $totalSen / 100]);

        return $totalSen / 100;
    }

    /** Kode pesanan unik; bila bentrok (jarang), ulangi dengan nomor urut atau bagian acak baru. */
    private function simpanPesananBaru(array $data): int
    {
        $urutan = $this->pesanan->hariIni()->countAllResults() + 1;

        for ($percobaan = 1; $percobaan <= 5; $percobaan++, $urutan++) {
            $kode = KodePesananGenerator::buat($urutan);
            if ($this->pesanan->where('kode_pesanan', $kode)->first() !== null) {
                continue;
            }
            try {
                $id = $this->pesanan->insert($data + ['kode_pesanan' => $kode, 'total' => 0, 'waktu_dibuat' => date('Y-m-d H:i:s')]);
            } catch (DatabaseException $e) {
                continue;
            }
            if ($id !== false) {
                return (int) $id;
            }
        }

        throw new DomainException('Gagal membuat kode pesanan. Coba lagi.');
    }
}
