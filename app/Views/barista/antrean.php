<?php
$lajur = [
    ['judul' => 'Menunggu', 'data' => $menunggu, 'aksi' => 'diproses', 'tombol' => 'Mulai proses', 'badge' => 'b-wait'],
    ['judul' => 'Diproses', 'data' => $diproses, 'aksi' => 'selesai', 'tombol' => 'Tandai selesai', 'badge' => 'b-proc'],
    ['judul' => 'Selesai', 'data' => $selesai, 'aksi' => null, 'tombol' => null, 'badge' => 'b-done'],
];
?>
<?= $this->extend('layouts/app') ?>
<?= $this->section('judul') ?>Antrean Pesanan<?= $this->endSection() ?>
<?= $this->section('subjudul') ?>Diurutkan dari yang paling lama menunggu. Pesanan mandiri tampil setelah pembayaran lunas.<?= $this->endSection() ?>

<?php /* S-04: Barista antrean pesanan (FR-08, FR-09) */ ?>
<?= $this->section('isi') ?>
<div class="kolom">
    <?php foreach ($lajur as $l): ?>
        <div class="col gap12">
            <div class="row gap8"><span class="b"><?= $l['judul'] ?></span><span class="badge <?= $l['badge'] ?>"><?= count($l['data']) ?></span></div>
            <?php if ($l['data'] === []): ?>
                <div class="note">Tidak ada pesanan.</div>
            <?php endif ?>
            <?php foreach ($l['data'] as $p): ?>
                <div class="kartu-pesanan aksen-<?= $l['badge'] ?>">
                    <div class="row" style="justify-content:space-between"><span class="kode">#<?= esc($p['kode_pesanan']) ?></span><span class="mut"><?= ikon('jam', 13) ?> <?= esc(waktu_lalu($p['waktu_dibuat'])) ?></span></div>
                    <div class="mut"><?= esc(ringkasan_jenis($p)) ?><?= $p['sumber'] === 'mandiri' ? ' · Mandiri' : '' ?></div>
                    <div>
                        <?php foreach ($p['detail'] as $d): ?>
                            <div><?= esc($d['nama_menu']) ?> ×<?= (int) $d['jumlah'] ?></div>
                        <?php endforeach ?>
                    </div>
                    <?php if ($l['aksi']): ?>
                        <form method="post" action="<?= site_url('barista/pesanan/' . (int) $p['id_pesanan'] . '/status') ?>"><?= csrf_field() ?>
                            <input type="hidden" name="status" value="<?= $l['aksi'] ?>">
                            <button class="btn bp sm full" type="submit"><?= $l['tombol'] ?></button>
                        </form>
                    <?php endif ?>
                </div>
            <?php endforeach ?>
        </div>
    <?php endforeach ?>
</div>
<?= $this->endSection() ?>
