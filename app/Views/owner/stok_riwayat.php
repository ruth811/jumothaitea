<?= $this->extend('layouts/app') ?>
<?= $this->section('judul') ?>Riwayat Stok<?= $this->endSection() ?>
<?= $this->section('subjudul') ?><?= esc($bahan['nama_bahan']) ?> · stok sekarang <?= angka($bahan['stok']) ?> <?= esc($bahan['satuan']) ?><?= $this->endSection() ?>

<?php /* Riwayat perubahan stok: pembelian, pengurangan dari pesanan (resep), pembatalan, koreksi manual. */ ?>
<?= $this->section('isi') ?>
<div class="row" style="justify-content:flex-start"><a class="btn bo sm" href="<?= site_url('owner/stok') ?>">‹ Kembali ke stok</a></div>
<div class="tbl">
    <div class="tr th"><div class="c2">Waktu</div><div class="c2">Jenis</div><div class="c2 num">Perubahan</div><div class="c2 num">Stok setelah</div><div class="c1">Keterangan</div></div>
    <?php if ($mutasi === []): ?><div class="tr mut">Belum ada perubahan stok yang tercatat.</div><?php endif ?>
    <?php foreach ($mutasi as $m): $plus = (float) $m['jumlah'] > 0; ?>
        <div class="tr">
            <div class="c2"><?= esc(date('d/m H:i', strtotime($m['waktu']))) ?></div>
            <div class="c2"><?= esc(ucfirst($m['jenis'])) ?></div>
            <div class="c2 num b <?= $plus ? '' : 'teks-bahaya' ?>"><?= $plus ? '+' : '' ?><?= angka($m['jumlah']) ?> <?= esc($bahan['satuan']) ?></div>
            <div class="c2 num"><?= angka($m['stok_setelah']) ?></div>
            <div class="c1 mut"><?= $m['kode_pesanan'] ? 'Pesanan #' . esc($m['kode_pesanan']) : esc($m['keterangan'] ?? '') ?></div>
        </div>
    <?php endforeach ?>
</div>
<div class="note">Menampilkan 100 perubahan terakhir.</div>
<?= $this->endSection() ?>
