<?php

/**
 * Uji logika inti tanpa CodeIgniter dan tanpa database: php tests/jalankan_uji_logika.php
 * Menguji kelas murni PHP (tanpa CodeIgniter): KembalianCalculator, KodePesananGenerator, StatusPesanan, StatusStok.
 * Ini bukan pengganti Black Box Testing Minggu 4; hanya pagar pengaman untuk aturan hitungan dan status.
 */

declare(strict_types=1);

$akar = dirname(__DIR__);
foreach ([
    'Enums/Peran', 'Enums/SumberPesanan', 'Enums/JenisPesanan', 'Enums/PlatformDelivery', 'Enums/StatusPesanan',
    'Enums/StatusPembayaran', 'Enums/MetodePembayaran', 'Enums/KategoriPengeluaran', 'Enums/StatusStok',
    'Services/KembalianCalculator', 'Services/KodePesananGenerator',
] as $berkas) {
    require_once "$akar/app/$berkas.php";
}

use App\Enums\StatusPesanan;
use App\Enums\StatusStok;
use App\Services\KembalianCalculator;
use App\Services\KodePesananGenerator;

$lulus = 0;
$gagal = 0;

function uji(string $nama, callable $fn): void
{
    global $lulus, $gagal;
    try {
        $fn();
        $lulus++;
        echo "  [LULUS] $nama\n";
    } catch (Throwable $e) {
        $gagal++;
        echo "  [GAGAL] $nama -> ".$e->getMessage()."\n";
    }
}

function sama(mixed $diharapkan, mixed $nyata, string $ket = ''): void
{
    if ($diharapkan !== $nyata) {
        throw new RuntimeException(sprintf('%s diharapkan %s, didapat %s', $ket, var_export($diharapkan, true), var_export($nyata, true)));
    }
}

function melempar(string $kelas, callable $fn): void
{
    try {
        $fn();
    } catch (Throwable $e) {
        if ($e instanceof $kelas) {
            return;
        }
        throw new RuntimeException('Melempar '.get_class($e).', bukan '.$kelas);
    }
    throw new RuntimeException("Tidak melempar $kelas");
}

echo "KembalianCalculator (FR-12, NFR-05, NFR-07)\n";
uji('contoh S-06: tagihan 30000, uang 50000 -> kembalian 20000', fn () => sama(20000.0, KembalianCalculator::hitung(50000, 30000)));
uji('uang pas -> kembalian 0', fn () => sama(0.0, KembalianCalculator::hitung(58000, 58000)));
uji('tanpa selisih pecahan: 0.1 + 0.2 dibayar 0.3 -> 0', fn () => sama(0.0, KembalianCalculator::hitung(0.3, 0.1 + 0.2)));
uji('nominal string dari form diterima', fn () => sama(2000.0, KembalianCalculator::hitung('50000', '48000')));
uji('uang kurang dari tagihan ditolak (S-07)', fn () => melempar(InvalidArgumentException::class, fn () => KembalianCalculator::hitung(20000, 30000)));
uji('uang negatif ditolak', fn () => melempar(InvalidArgumentException::class, fn () => KembalianCalculator::hitung(-5000, 30000)));
uji('uang nol ditolak', fn () => melempar(InvalidArgumentException::class, fn () => KembalianCalculator::hitung(0, 30000)));
uji('bukan angka ditolak', fn () => melempar(InvalidArgumentException::class, fn () => KembalianCalculator::hitung('abc', 30000)));

echo "\nKodePesananGenerator (NFR-03)\n";
uji('format contoh SRS: urutan 17 + KAM -> A017-KAM', fn () => sama('A017-KAM', KodePesananGenerator::format(17, 'KAM')));
uji('urutan 5 diberi nol di depan', fn () => sama('A005-ABC', KodePesananGenerator::format(5, 'ABC')));
uji('urutan di atas 999 tidak dipotong', fn () => sama('A1000-ABC', KodePesananGenerator::format(1000, 'ABC')));
uji('bagian acak 3 karakter dari alfabet tanpa I, O, 0, 1', function () {
    for ($i = 0; $i < 500; $i++) {
        $acak = KodePesananGenerator::acak();
        sama(1, preg_match('/^[A-HJ-NP-Z2-9]{3}$/', $acak), "acak '$acak'");
    }
});
uji('kode lengkap cocok pola dan muat VARCHAR(12)', function () {
    $kode = KodePesananGenerator::buat(17);
    sama(1, preg_match('/^A\d{3,}-[A-HJ-NP-Z2-9]{3}$/', $kode), $kode);
    if (strlen($kode) > 12) {
        throw new RuntimeException("Kode '$kode' lebih dari 12 karakter");
    }
});
uji('pengacak bisa disuntik untuk uji (deterministik)', fn () => sama('AAA', KodePesananGenerator::acak(3, fn () => 0)));
uji('kode tidak mudah ditebak: 200 kode berurutan memiliki bagian acak berbeda', function () {
    $set = [];
    for ($i = 0; $i < 200; $i++) {
        $set[KodePesananGenerator::acak()] = true;
    }
    if (count($set) < 150) {
        throw new RuntimeException('Bagian acak terlalu sering berulang: '.count($set));
    }
});

echo "\nStatusPesanan (SRS 3.2)\n";
uji('menunggu pembayaran -> menunggu atau dibatalkan', function () {
    $s = StatusPesanan::MenungguPembayaran;
    sama(true, $s->bolehBerubahKe(StatusPesanan::Menunggu));
    sama(true, $s->bolehBerubahKe(StatusPesanan::Dibatalkan));
    sama(false, $s->bolehBerubahKe(StatusPesanan::Diproses));
});
uji('menunggu -> diproses atau dibatalkan, tidak boleh langsung selesai', function () {
    $s = StatusPesanan::Menunggu;
    sama(true, $s->bolehBerubahKe(StatusPesanan::Diproses));
    sama(true, $s->bolehBerubahKe(StatusPesanan::Dibatalkan));
    sama(false, $s->bolehBerubahKe(StatusPesanan::Selesai));
});
uji('diproses -> selesai saja (tidak bisa dibatalkan)', function () {
    $s = StatusPesanan::Diproses;
    sama(true, $s->bolehBerubahKe(StatusPesanan::Selesai));
    sama(false, $s->bolehBerubahKe(StatusPesanan::Dibatalkan));
    sama(false, $s->bolehBerubahKe(StatusPesanan::Menunggu));
});
uji('selesai dan dibatalkan adalah status akhir', function () {
    sama([], StatusPesanan::Selesai->tujuanBoleh());
    sama([], StatusPesanan::Dibatalkan->tujuanBoleh());
});
uji('nilai enum persis sama dengan nilai ENUM database', fn () => sama(
    ['menunggu pembayaran', 'menunggu', 'diproses', 'selesai', 'dibatalkan'],
    array_map(fn ($c) => $c->value, StatusPesanan::cases()),
));
uji('"menunggu" tampil sebagai "Dalam antrean" bagi pelanggan', function () {
    sama('Dalam antrean', StatusPesanan::Menunggu->labelPelanggan());
    sama('Diproses', StatusPesanan::Diproses->labelPelanggan());
});

echo "\nStatusStok (UC17, FR-15; data contoh S-12)\n";
uji('Susu UHT 15 liter, batas 5 -> aman', fn () => sama(StatusStok::Aman, StatusStok::dari(15, 5)));
uji('Teh Thai 400 gram, batas 500 -> hampir habis', fn () => sama(StatusStok::HampirHabis, StatusStok::dari(400, 500)));
uji('Mie kuning 1 kg, batas 2 -> hampir habis', fn () => sama(StatusStok::HampirHabis, StatusStok::dari('1.00', '2.00')));
uji('Matcha bubuk 0, batas 200 -> habis', fn () => sama(StatusStok::Habis, StatusStok::dari(0, 200)));
uji('stok sama dengan batas minimum -> hampir habis', fn () => sama(StatusStok::HampirHabis, StatusStok::dari(5, 5)));

echo "\nHasil: $lulus lulus, $gagal gagal\n";
exit($gagal === 0 ? 0 : 1);
