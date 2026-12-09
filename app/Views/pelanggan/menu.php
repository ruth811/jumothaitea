<?= $this->extend('layouts/pelanggan') ?>
<?= $this->section('judul') ?>Menu dan Harga<?= $this->endSection() ?>

<?php /* S-19: menu dan harga (FR-02, UC02) dan pilihan menu untuk pemesanan mandiri (FR-03, UC03). */ ?>
<?= $this->section('isi') ?>
<div class="mhead" style="background-image:linear-gradient(180deg,rgba(30,18,10,.72),rgba(30,18,10,.45) 50%,rgba(30,18,10,.88)),url('<?= base_url('img/kafe.png') ?>')">
    <div class="row" style="justify-content:space-between">
        <div class="brand">Jumothaitea</div>
        <?php if ($meja): ?><span class="pill-kaca">Dine-in · Meja <?= esc($meja) ?></span><?php endif ?>
    </div>
    <div class="sub" style="color:#F6DCC3;margin-top:0">Pilih menu favoritmu, lalu kirim pesanan.</div>
    <div class="chips">
        <?php foreach ($kategori as $k): ?>
            <a class="pill" href="#kat-<?= (int) $k['id_kategori'] ?>"><?= esc($k['nama_kategori']) ?></a>
        <?php endforeach ?>
    </div>
</div>

<form method="post" action="<?= site_url('pesan/keranjang') ?>" id="form-menu" class="mbody">
    <?= csrf_field() ?>
    <?php foreach ($kategori as $k): ?>
        <div class="over" id="kat-<?= (int) $k['id_kategori'] ?>" style="margin-top:8px"><?= esc($k['nama_kategori']) ?></div>
        <?php foreach ($k['menu'] as $m): ?>
            <div class="mi">
                <img class="mi-gambar" src="<?= gambar_kategori($k['nama_kategori']) ?>" alt="" loading="lazy">
                <div style="flex:1;min-width:0">
                    <div class="b"><?= esc($m['nama_menu']) ?></div>
                    <div class="b acc" style="font-size:13px"><?= rupiah($m['harga']) ?></div>
                </div>
                <div class="qty">
                    <button type="button" class="qb" data-aksi="kurang" aria-label="Kurangi <?= esc($m['nama_menu'], 'attr') ?>">−</button>
                    <input class="inp" type="number" min="0" max="99" name="item[<?= (int) $m['id_menu'] ?>]" value="<?= (int) ($keranjang[$m['id_menu']] ?? 0) ?>" data-harga="<?= (int) $m['harga'] ?>" aria-label="Jumlah <?= esc($m['nama_menu'], 'attr') ?>">
                    <button type="button" class="qb p" data-aksi="tambah" aria-label="Tambah <?= esc($m['nama_menu'], 'attr') ?>">+</button>
                </div>
            </div>
        <?php endforeach ?>
    <?php endforeach ?>

    <div class="sticky-total">
        <div><div class="mut" id="jumlah-item">0 item</div><div class="big" id="total-tampil" style="font-size:24px">Rp0</div></div>
        <button class="btn bp" type="submit">Lihat pesanan</button>
    </div>
    <a class="mut" style="text-align:center;font-size:13px" href="<?= site_url('status') ?>">Sudah memesan? Cek status dengan kode pesanan</a>
</form>
<?= $this->endSection() ?>

<?= $this->section('skrip') ?>
<script src="<?= base_url('js/jumlah.js') ?>"></script>
<script>hitungJumlah('form-menu');</script>
<?= $this->endSection() ?>
