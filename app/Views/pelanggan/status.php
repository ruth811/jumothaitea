<?php
$langkah = [
    'menunggu pembayaran' => ['Menunggu pembayaran', 'Bayar tunai ke owner di kasir atau selesaikan QRIS.'],
    'menunggu' => ['Dalam antrean', 'Pesanan masuk antrean barista.'],
    'diproses' => ['Diproses', 'Barista sedang membuat pesanan.'],
    'selesai' => ['Selesai', 'Dine-in diantar ke meja, takeaway siap diambil.'],
];
$urut = array_keys($langkah);
?>
<?= $this->extend('layouts/pelanggan') ?>
<?= $this->section('judul') ?>Status pesanan<?= $this->endSection() ?>

<?php /* S-26 sampai S-28: status pesanan dengan kode tanpa login (FR-04, UC05). */ ?>
<?= $this->section('isi') ?>
<div class="mbody" style="padding-top:24px">
    <div class="mh" style="font-size:26px;text-align:center">Status pesanan</div>

    <?php if ($pesanan): $st = $pesanan['status']; ?>
        <div class="card col gap8" style="text-align:center">
            <div class="over">Kode pesanan</div>
            <div class="kode-besar" style="font-size:32px"><?= esc($pesanan['kode_pesanan']) ?></div>
            <div class="mut" style="font-size:13px"><?= esc(ringkasan_jenis($pesanan)) ?> · Total <?= rupiah($pesanan['total']) ?></div>
        </div>
        <?php if ($st === 'dibatalkan'): ?>
            <div class="alert a-bad">Pesanan dibatalkan<?= ($bayar['metode'] ?? '') === 'QRIS' ? ' karena pembayaran QRIS tidak diterima dalam 5 menit' : '' ?>.</div>
            <a class="btn bp full" href="<?= site_url('menu' . ($pesanan['nomor_meja'] ? '?meja=' . rawurlencode($pesanan['nomor_meja']) : '')) ?>">Buat pesanan baru</a>
        <?php else: $posisi = array_search($st, $urut, true); ?>
            <ul class="linimasa">
                <?php foreach ($langkah as $kunci => [$judul, $ket]): $i = array_search($kunci, $urut, true);
                    if ($kunci === 'menunggu pembayaran' && $pesanan['sumber'] !== 'mandiri') { continue; } ?>
                    <li class="<?= $i < $posisi ? 'lewat' : ($i === $posisi ? 'kini' : '') ?>"><b><?= $judul ?></b><br><small class="mut"><?= $ket ?></small></li>
                <?php endforeach ?>
            </ul>
            <div class="col gap8">
                <?php foreach ($pesanan['detail'] as $d): ?>
                    <div class="row" style="justify-content:space-between;font-size:14px"><span><?= esc($d['nama_menu']) ?> ×<?= (int) $d['jumlah'] ?></span><span><?= rupiah($d['subtotal']) ?></span></div>
                <?php endforeach ?>
            </div>
            <a class="btn bo full" href="<?= site_url('status?kode=' . $pesanan['kode_pesanan']) ?>">Muat ulang status</a>
        <?php endif ?>
    <?php else: ?>
        <div class="mut" style="text-align:center">Masukkan kode pesanan yang Anda dapat saat memesan.</div>
    <?php endif ?>

    <form method="get" action="<?= site_url('status') ?>" class="col gap8" style="margin-top:8px">
        <label class="lbl" for="kode">Cek status dengan kode pesanan</label>
        <div class="row gap8">
            <input id="kode" name="kode" class="inp <?= isset($galat) ? 'err' : '' ?>" placeholder="Masukkan kode, mis. A017-K4M" value="<?= esc($kode) ?>" maxlength="12" style="text-transform:uppercase">
            <button class="btn bo" type="submit">Cek</button>
        </div>
        <?php if (isset($galat)): ?><div class="errt"><?= esc($galat) ?></div><?php endif ?>
    </form>
</div>
<?= $this->endSection() ?>
