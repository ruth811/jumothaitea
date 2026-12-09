<?= $this->extend('layouts/pelanggan') ?>
<?= $this->section('judul') ?>Pesanan diterima<?= $this->endSection() ?>

<?php /* S-25: bayar tunai di kasir; pesanan masuk antrean setelah owner mencatat pembayaran (FR-20, SQ3). */ ?>
<?= $this->section('isi') ?>
<div class="mbody" style="padding-top:40px;text-align:center">
    <div class="ikon-bulat warn">◷</div>
    <div class="mh" style="font-size:26px">Pesanan diterima</div>
    <div class="mut">Bayar tunai ke owner di kasir dengan menyebut kode pesanan ini.</div>
    <div class="card col gap8">
        <div class="over">Kode pesanan</div>
        <div class="kode-besar" style="font-size:36px"><?= esc($pesanan['kode_pesanan']) ?></div>
        <div class="mut" style="font-size:13px"><?= esc(ringkasan_jenis($pesanan)) ?> · Total <?= rupiah($pesanan['total']) ?></div>
        <div><span class="badge b-wait">Menunggu pembayaran</span></div>
    </div>
    <ol class="note" style="text-align:left;padding-left:34px;margin:0">
        <li>Tunjukkan kode ini ke owner.</li>
        <li>Bayar tunai sebesar <?= rupiah($pesanan['total']) ?>.</li>
        <li>Pesanan masuk antrean setelah owner mencatat pembayaran.</li>
    </ol>
    <a class="btn bp full" href="<?= site_url('status?kode=' . $pesanan['kode_pesanan']) ?>">Lihat status pesanan</a>
</div>
<?= $this->endSection() ?>
