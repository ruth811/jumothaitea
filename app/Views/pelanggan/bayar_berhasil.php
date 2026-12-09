<?= $this->extend('layouts/pelanggan') ?>
<?= $this->section('judul') ?>Pembayaran berhasil<?= $this->endSection() ?>

<?php /* S-23: pembayaran berhasil, pesanan masuk antrean barista (FR-21). */ ?>
<?= $this->section('isi') ?>
<div class="mbody" style="padding-top:40px;text-align:center">
    <div class="ikon-bulat ok">✓</div>
    <div class="mh" style="font-size:26px">Pembayaran berhasil</div>
    <div class="mut">Terima kasih. Pesanan Anda sudah masuk antrean barista.</div>
    <div class="card col gap8" style="text-align:left">
        <div class="row" style="justify-content:space-between"><span class="mut">Kode pesanan</span><span class="kode-besar" style="font-size:20px"><?= esc($pesanan['kode_pesanan']) ?></span></div>
        <div class="row" style="justify-content:space-between"><span class="mut">Pesanan</span><span><?= esc(ringkasan_jenis($pesanan)) ?></span></div>
        <div class="row" style="justify-content:space-between"><span class="mut">Metode</span><span><?= esc($bayar['metode'] === 'QRIS' ? 'QRIS' : 'Tunai') ?></span></div>
        <div class="row" style="justify-content:space-between"><span class="mut">Total</span><span class="b"><?= rupiah($bayar['jumlah_tagihan']) ?></span></div>
        <div class="row" style="justify-content:space-between"><span class="mut">Status pembayaran</span><span class="badge b-done">Lunas</span></div>
    </div>
    <div class="note">Simpan kode pesanan untuk melihat status pesanan.</div>
    <a class="btn bp full" href="<?= site_url('status?kode=' . $pesanan['kode_pesanan']) ?>">Lihat status pesanan</a>
</div>
<?= $this->endSection() ?>
