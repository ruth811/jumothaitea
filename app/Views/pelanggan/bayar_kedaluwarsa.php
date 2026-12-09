<?= $this->extend('layouts/pelanggan') ?>
<?= $this->section('judul') ?>Waktu pembayaran habis<?= $this->endSection() ?>

<?php /* S-24: QRIS tidak dibayar dalam 5 menit, pesanan dibatalkan otomatis (FR-20). */ ?>
<?= $this->section('isi') ?>
<div class="mbody" style="padding-top:40px;text-align:center">
    <div class="ikon-bulat warn">◷</div>
    <div class="mh" style="font-size:26px">Waktu pembayaran habis</div>
    <div class="mut">Pesanan <?= esc($pesanan['kode_pesanan']) ?> dibatalkan otomatis karena pembayaran QRIS tidak diterima dalam 5 menit. Anda tidak dikenai biaya.</div>
    <div class="note">Jika Anda sudah membayar tetapi pesanan dibatalkan, tunjukkan bukti pembayaran ke owner di kasir.</div>
    <a class="btn bp full" href="<?= site_url('menu' . ($pesanan['nomor_meja'] ? '?meja=' . rawurlencode($pesanan['nomor_meja']) : '')) ?>">Buat pesanan baru</a>
</div>
<?= $this->endSection() ?>
