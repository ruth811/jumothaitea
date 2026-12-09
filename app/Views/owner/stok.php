<?= $this->extend('layouts/app') ?>
<?= $this->section('judul') ?>Stok Bahan Baku<?= $this->endSection() ?>
<?= $this->section('subjudul') ?>Pantau bahan dan tanda hampir habis. Stok berkurang otomatis saat pesanan masuk antrean (sesuai resep menu) dan bertambah saat pembelian dicatat di Pengeluaran.<?= $this->endSection() ?>

<?php /* S-12: daftar stok dan tanda hampir habis (FR-14, FR-15, UC16) */ ?>
<?= $this->section('isi') ?>
<?php if ($perhatian > 0): ?>
    <div class="alert a-warn"><?= ikon('peringatan') ?> <?= $perhatian ?> bahan hampir habis atau habis. Segera lakukan pembelian.</div>
<?php endif ?>
<div class="row" style="justify-content:flex-end"><a class="btn bp" href="<?= site_url('owner/stok/baru') ?>">+ Tambah bahan</a></div>
<div class="tbl">
    <div class="tr th"><div class="c1">Bahan</div><div class="c2 num">Stok</div><div class="c2">Satuan</div><div class="c2 num">Batas minimum</div><div class="c2">Status</div><div class="c2 cr">Aksi</div></div>
    <?php if ($bahan === []): ?><div class="tr mut">Belum ada bahan baku.</div><?php endif ?>
    <?php foreach ($bahan as $b): $st = $b['status']; ?>
        <div class="tr">
            <div class="c1 b"><?= esc($b['nama_bahan']) ?></div>
            <div class="c2 num b"><?= angka($b['stok']) ?></div>
            <div class="c2"><?= esc($b['satuan']) ?></div>
            <div class="c2 num"><?= angka($b['batas_minimum']) ?></div>
            <div class="c2"><span class="badge <?= $st === \App\Enums\StatusStok::Aman ? 'b-done' : ($st === \App\Enums\StatusStok::Habis ? 'b-bad' : 'b-wait') ?>"><?= ucfirst($st->value) ?></span></div>
            <div class="c2 cr row gap8" style="justify-content:flex-end"><a class="btn bo sm" href="<?= site_url('owner/stok/' . (int) $b['id_bahan'] . '/riwayat') ?>">Riwayat</a><a class="btn bo sm" href="<?= site_url('owner/stok/' . (int) $b['id_bahan'] . '/ubah') ?>">Ubah stok</a></div>
        </div>
    <?php endforeach ?>
</div>
<div class="note">Status "hampir habis" muncul bila stok sama dengan atau di bawah batas minimum, "habis" bila stok 0 atau kurang. Pesanan tetap diterima walau stok di sistem tidak cukup, sehingga stok bisa menjadi nol atau minus; bila itu terjadi, cek stok fisik lalu perbarui lewat "Ubah stok". Bahan yang dipakai tiap menu diatur di Kelola menu, tombol "Atur resep".</div>
<?= $this->endSection() ?>
