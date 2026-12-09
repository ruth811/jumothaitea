<?php
use App\Enums\Peran;

$peran = Peran::from(session('peran'));
$nama = session('nama');
$galat = session('errors') ?? [];
$uri = service('request')->getUri()->getPath();
$aktif = static fn (string $awalan) => str_starts_with($uri, $awalan) ? 'on' : '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($this->renderSection('judul', true)) ?> - Jumothaitea</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,400;9..144,600;9..144,700&amp;family=Inter:wght@400;500;600;700&amp;display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= base_url('css/jumothaitea.css') ?>">
</head>
<body>
<div class="app">
    <aside class="side">
        <div class="brandrow"><span class="logo"><?= ikon('cangkir', 18) ?></span><span class="brand">Jumothaitea</span></div>
        <div class="brandsub">Pesanan &amp; Keuangan</div>

        <div class="navlabel"><?= esc(strtoupper($peran->label())) ?></div>
        <nav class="nav">
            <?php if ($peran === Peran::Waiter): ?>
                <a class="ni <?= $aktif('waiter/pesanan/baru') ?>" href="<?= site_url('waiter/pesanan/baru') ?>"><?= ikon('catat') ?>Catat pesanan</a>
                <a class="ni <?= $uri === 'waiter/pesanan' ? 'on' : '' ?>" href="<?= site_url('waiter/pesanan') ?>"><?= ikon('daftar') ?>Daftar pesanan</a>
            <?php elseif ($peran === Peran::Barista): ?>
                <a class="ni <?= $aktif('barista/antrean') ?>" href="<?= site_url('barista/antrean') ?>"><?= ikon('cangkir') ?>Antrean pesanan</a>
            <?php else: ?>
                <a class="ni <?= $uri === 'owner' ? 'on' : '' ?>" href="<?= site_url('owner') ?>"><?= ikon('dashboard') ?>Dashboard</a>
                <a class="ni <?= $aktif('owner/pembayaran') ?>" href="<?= site_url('owner/pembayaran') ?>"><?= ikon('dompet') ?>Pembayaran</a>
                <a class="ni <?= $aktif('owner/menu') ?>" href="<?= site_url('owner/menu') ?>"><?= ikon('menu') ?>Kelola menu</a>
                <a class="ni <?= $aktif('owner/stok') ?>" href="<?= site_url('owner/stok') ?>"><?= ikon('stok') ?>Stok bahan</a>
                <a class="ni <?= $aktif('owner/pengeluaran') ?>" href="<?= site_url('owner/pengeluaran') ?>"><?= ikon('struk') ?>Pengeluaran</a>
                <a class="ni <?= $aktif('owner/laporan') ?>" href="<?= site_url('owner/laporan') ?>"><?= ikon('laporan') ?>Laporan</a>
                <a class="ni <?= $aktif('owner/akun') ?>" href="<?= site_url('owner/akun') ?>"><?= ikon('staf') ?>Akun staf</a>
            <?php endif ?>
        </nav>

        <div class="grow"></div>
        <form method="post" action="<?= site_url('logout') ?>"><?= csrf_field() ?>
            <button class="ni keluar" type="submit"><?= ikon('keluar') ?>Keluar</button>
        </form>
        <div class="user">
            <div class="av"><?= esc(strtoupper(mb_substr($nama, 0, 1))) ?></div>
            <div><div class="un"><?= esc($nama) ?></div><div class="ur"><?= esc($peran->label()) ?></div></div>
        </div>
    </aside>

    <main class="main">
        <div class="top">
            <div>
                <div class="h1"><?= esc($this->renderSection('judul', true)) ?></div>
                <div class="sub"><?= esc($this->renderSection('subjudul', true)) ?></div>
            </div>
            <div class="date"><?= ikon('jam', 14) ?> <?= tanggal_id() ?></div>
        </div>

        <?php if (session('sukses')): ?><div class="alert a-ok"><?= esc(session('sukses')) ?></div><?php endif ?>
        <?php if (session('galat')): ?><div class="alert a-bad"><?= esc(session('galat')) ?></div><?php endif ?>

        <?= $this->renderSection('isi') ?>
    </main>
</div>
<?= $this->renderSection('skrip') ?>
</body>
</html>
