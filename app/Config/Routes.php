<?php

use CodeIgniter\Router\RouteCollection;

/**
 * Rute Jumothaitea (Minggu 4: versi fungsional). Salin berkas ini menggantikan app/Config/Routes.php bawaan CI4.
 * Filter "auth" dan "peran" didaftarkan di app/Config/Filters.php (lihat README).
 *
 * @var RouteCollection $routes
 */
$routes->setAutoRoute(false); // semua rute harus didaftarkan eksplisit (NFR-03)

// Publik
$routes->get('/', static fn () => redirect()->to('/login'));
$routes->get('menu', 'Pelanggan\MenuController::index');           // UC02, S-19
$routes->get('login', 'AuthController::tampilLogin');              // UC01, S-01
$routes->post('login', 'AuthController::login');
$routes->post('logout', 'AuthController::logout', ['filter' => 'auth']);

// Pelanggan (tanpa login): pemesanan mandiri, pembayaran, status (UC03, UC04, UC05)
$routes->post('pesan/keranjang', 'Pelanggan\PesanController::keranjang');
$routes->get('pesan', 'Pelanggan\PesanController::index');                 // S-20, S-21
$routes->post('pesan', 'Pelanggan\PesanController::kirim');
$routes->get('bayar/(:segment)', 'Pelanggan\BayarController::tampil/$1');   // S-22 s.d. S-25
$routes->post('bayar/(:segment)/simulasi', 'Pelanggan\BayarController::simulasi/$1');
$routes->get('status', 'Pelanggan\StatusController::index');               // S-26 s.d. S-28

// Notifikasi penyedia QRIS (FR-21). Dikecualikan dari CSRF, diverifikasi dengan tanda tangan HMAC.
$routes->post('qris/webhook', 'QrisWebhookController::terima');

// Waiter
$routes->group('waiter', ['filter' => 'peran:waiter'], static function ($routes) {
    $routes->get('pesanan/baru', 'Waiter\PesananController::baru');           // S-02
    $routes->post('pesanan', 'Waiter\PesananController::simpan');
    $routes->get('pesanan', 'Waiter\PesananController::index');               // S-03
    $routes->get('pesanan/(:num)/ubah', 'Waiter\PesananController::ubah/$1');   // FR-07
    $routes->post('pesanan/(:num)/ubah', 'Waiter\PesananController::perbarui/$1');
    $routes->post('pesanan/(:num)/batal', 'Waiter\PesananController::batal/$1');
});

// Barista
$routes->group('barista', ['filter' => 'peran:barista'], static function ($routes) {
    $routes->get('antrean', 'Barista\AntreanController::index');              // S-04
    $routes->post('pesanan/(:num)/status', 'Barista\AntreanController::ubahStatus/$1');
});

// Owner
$routes->group('owner', ['filter' => 'peran:owner'], static function ($routes) {
    $routes->get('/', 'Owner\DashboardController::index');                    // S-05
    $routes->get('pembayaran', 'Owner\PembayaranController::index');          // S-06, S-08
    $routes->get('pembayaran/pesanan/(:num)', 'Owner\PembayaranController::form/$1');
    $routes->post('pembayaran/pesanan/(:num)', 'Owner\PembayaranController::simpan/$1');
    $routes->post('pembayaran/(:num)/konfirmasi', 'Owner\PembayaranController::konfirmasi/$1');

    // Menu dan kategori (FR-10, UC11, S-09 s.d. S-11)
    $routes->get('menu', 'Owner\MenuController::index');
    $routes->get('menu/baru', 'Owner\MenuController::baru');
    $routes->post('menu', 'Owner\MenuController::simpan');
    $routes->get('menu/(:num)/ubah', 'Owner\MenuController::ubah/$1');
    $routes->post('menu/(:num)/ubah', 'Owner\MenuController::perbarui/$1');
    $routes->post('menu/(:num)/tersedia', 'Owner\MenuController::tersedia/$1');
    $routes->post('menu/(:num)/hapus', 'Owner\MenuController::hapus/$1');
    $routes->get('menu/(:num)/resep', 'Owner\MenuController::resep/$1');           // revisi: resep menu
    $routes->post('menu/(:num)/resep', 'Owner\MenuController::simpanResep/$1');
    $routes->post('menu/kemasan-pesanan', 'Owner\MenuController::simpanKemasanPesanan'); // kantong plastik per pesanan bawa pulang
    $routes->post('kategori', 'Owner\MenuController::simpanKategori');
    $routes->post('kategori/(:num)/ubah', 'Owner\MenuController::ubahKategori/$1');
    $routes->post('kategori/(:num)/hapus', 'Owner\MenuController::hapusKategori/$1');

    // Stok bahan baku (FR-14, FR-15, UC16, S-12 s.d. S-14)
    $routes->get('stok', 'Owner\StokController::index');
    $routes->get('stok/baru', 'Owner\StokController::baru');
    $routes->post('stok', 'Owner\StokController::simpan');
    $routes->get('stok/(:num)/ubah', 'Owner\StokController::ubah/$1');
    $routes->post('stok/(:num)/ubah', 'Owner\StokController::perbarui/$1');
    $routes->get('stok/(:num)/riwayat', 'Owner\StokController::riwayat/$1');

    // Pengeluaran (FR-16, UC18, S-15), laporan (FR-17, FR-18, UC19, S-16)
    $routes->get('pengeluaran', 'Owner\PengeluaranController::index');
    $routes->post('pengeluaran', 'Owner\PengeluaranController::simpan');
    $routes->get('laporan', 'Owner\LaporanController::index');
    $routes->get('laporan/unduh', 'Owner\LaporanController::unduh');
    $routes->get('laporan/unduh-excel', 'Owner\LaporanController::unduhExcel'); // laporan Excel rapi (.xlsx)

    // Akun staf (FR-19, UC20, S-17, S-18)
    $routes->get('akun', 'Owner\AkunController::index');
    $routes->get('akun/baru', 'Owner\AkunController::baru');
    $routes->post('akun', 'Owner\AkunController::simpan');
    $routes->post('akun/(:num)/status', 'Owner\AkunController::ubahStatus/$1');
    $routes->post('akun/(:num)/sandi', 'Owner\AkunController::aturSandi/$1');
});
