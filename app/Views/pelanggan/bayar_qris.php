<?= $this->extend('layouts/pelanggan') ?>
<?= $this->section('judul') ?>Bayar QRIS<?= $this->endSection() ?>

<?php /* S-22: bayar QRIS, menunggu pembayaran (FR-20). QRIS berlaku 5 menit. */ ?>
<?= $this->section('isi') ?>
<div class="mbody" style="padding-top:20px">
    <div class="mh" style="font-size:26px">Bayar QRIS</div>
    <div class="card row" style="justify-content:space-between;align-items:flex-end">
        <div><div class="over">Kode pesanan</div><div class="kode-besar"><?= esc($pesanan['kode_pesanan']) ?></div><div class="mut" style="font-size:12px"><?= esc(ringkasan_jenis($pesanan)) ?></div></div>
        <div style="text-align:right"><div class="over">Total</div><div class="big" style="font-size:22px"><?= rupiah($pesanan['total']) ?></div></div>
    </div>
    <div class="pill-waktu" id="hitung" data-sisa="<?= (int) $sisaDetik ?>">Selesaikan pembayaran dalam <b id="hitung-teks">--:--</b></div>
    <div class="card col gap8" style="align-items:center;text-align:center">
        <div class="row gap8"><span class="badge b-neu">QRIS</span><span class="b">Jumothaitea</span></div>
        <div class="qris-box"><?= $qr ?></div>
        <div class="mut" style="font-size:12px">Pindai dengan aplikasi pembayaran yang mendukung QRIS.<?= $modeUji ? '<br>Mode uji: kode ini simulasi, gunakan tombol di bawah.' : '' ?></div>
    </div>
    <div class="alert a-acc">Menunggu pembayaran. Halaman ini diperbarui otomatis setelah pembayaran berhasil.</div>

    <?php if ($modeUji): ?>
        <form method="post" action="<?= site_url('bayar/' . $pesanan['kode_pesanan'] . '/simulasi') ?>"><?= csrf_field() ?>
            <button class="btn bo full" type="submit" style="border-style:dashed">Mode uji: simulasikan pembayaran berhasil</button>
        </form>
    <?php endif ?>
    <a class="acc b" style="text-align:center;font-size:13px" href="<?= site_url('status?kode=' . $pesanan['kode_pesanan']) ?>">Cek status dengan kode pesanan</a>
</div>
<?= $this->endSection() ?>

<?= $this->section('skrip') ?>
<script>
(function () {
    var el = document.getElementById('hitung'), teks = document.getElementById('hitung-teks');
    var sisa = parseInt(el.dataset.sisa, 10), mulai = Date.now();
    function tik() {
        var s = Math.max(0, sisa - Math.floor((Date.now() - mulai) / 1000));
        teks.textContent = String(Math.floor(s / 60)).padStart(2, '0') + ':' + String(s % 60).padStart(2, '0');
        if (s === 0) { location.reload(); return; }
        setTimeout(tik, 1000);
    }
    tik();
    setInterval(function () { location.reload(); }, 15000); // cek status pembayaran tiap 15 detik
})();
</script>
<?= $this->endSection() ?>
