<?php $galat = session('errors') ?? []; ?>
<?= $this->extend('layouts/app') ?>
<?= $this->section('judul') ?>Kelola Menu<?= $this->endSection() ?>
<?= $this->section('subjudul') ?>Atur menu, harga, ketersediaan, dan kategori.<?= $this->endSection() ?>

<?php /* S-09 (menu) dan S-10 (kategori): FR-10, UC11 */ ?>
<?= $this->section('isi') ?>
<div class="row" style="justify-content:space-between;align-items:flex-end">
    <div class="tab">
        <a class="<?= $tab === 'menu' ? 'aktif' : '' ?>" href="<?= site_url('owner/menu') ?>">Menu</a>
        <a class="<?= $tab === 'kategori' ? 'aktif' : '' ?>" href="<?= site_url('owner/menu?tab=kategori') ?>">Kategori</a>
    </div>
    <?php if ($tab === 'menu'): ?><a class="btn bp" href="<?= site_url('owner/menu/baru') ?>">+ Tambah menu</a><?php endif ?>
</div>

<?php if ($tab === 'menu'): ?>
    <div class="chips" style="margin:0">
        <a class="pill <?= $filter === 0 ? 'pill-aktif' : '' ?>" href="<?= site_url('owner/menu') ?>">Semua</a>
        <?php foreach ($kategori as $k): ?>
            <a class="pill <?= $filter === (int) $k['id_kategori'] ? 'pill-aktif' : '' ?>" href="<?= site_url('owner/menu?kategori=' . (int) $k['id_kategori']) ?>"><?= esc($k['nama_kategori']) ?></a>
        <?php endforeach ?>
    </div>
    <div class="tbl">
        <div class="tr th"><div class="c1">Menu</div><div class="c2">Kategori</div><div class="c2 num">Harga</div><div class="c2">Tersedia</div><div class="c3 cr">Aksi</div></div>
        <?php if ($menu === []): ?><div class="tr mut">Belum ada menu.</div><?php endif ?>
        <?php foreach ($menu as $m): $on = pg_bool($m['tersedia']); ?>
            <div class="tr">
                <div class="c1"><div class="b"><?= esc($m['nama_menu']) ?></div><div class="mut" style="font-size:12px"><?= (int) $m['jumlah_bahan'] > 0 ? (int) $m['jumlah_bahan'] . ' bahan dalam resep' : 'Belum ada resep (stok tidak berkurang)' ?></div></div>
                <div class="c2"><?= esc($m['nama_kategori']) ?></div>
                <div class="c2 num b"><?= rupiah($m['harga']) ?></div>
                <div class="c2">
                    <form class="sebaris" method="post" action="<?= site_url('owner/menu/' . (int) $m['id_menu'] . '/tersedia') ?>"><?= csrf_field() ?>
                        <button type="submit" class="toggle <?= $on ? 'on' : '' ?>" aria-label="<?= $on ? 'Tandai tidak tersedia' : 'Tandai tersedia' ?>" title="<?= $on ? 'Tersedia' : 'Tidak tersedia' ?>"></button>
                    </form>
                    <span class="mut" style="font-size:12px;margin-left:6px"><?= $on ? 'Ya' : 'Tidak' ?></span>
                </div>
                <div class="c3 cr row gap8" style="justify-content:flex-end">
                    <a class="btn bo sm" href="<?= site_url('owner/menu/' . (int) $m['id_menu'] . '/resep') ?>">Atur resep</a>
                    <a class="btn bo sm" href="<?= site_url('owner/menu/' . (int) $m['id_menu'] . '/ubah') ?>">Ubah</a>
                    <form class="sebaris" method="post" action="<?= site_url('owner/menu/' . (int) $m['id_menu'] . '/hapus') ?>" onsubmit="return confirm('Hapus menu <?= esc($m['nama_menu'], 'js') ?>?')"><?= csrf_field() ?>
                        <button class="btn bo sm teks-bahaya" type="submit">Hapus</button>
                    </form>
                </div>
            </div>
        <?php endforeach ?>
    </div>
    <div class="note">Menu yang sudah pernah dipesan tidak dapat dihapus agar riwayat pesanan dan laporan tetap utuh. Gunakan tombol tersedia untuk menyembunyikannya dari pelanggan dan waiter.</div>
<?php else: ?>
    <form method="post" action="<?= site_url('owner/kategori') ?>" class="card row gap12" style="align-items:flex-start"><?= csrf_field() ?>
        <div class="grow">
            <label class="lbl" for="nama_kategori">Kategori baru</label>
            <input id="nama_kategori" name="nama_kategori" maxlength="50" class="inp <?= isset($galat['nama_kategori']) ? 'err' : '' ?>" value="<?= esc(old('nama_kategori')) ?>" placeholder="mis. Non-kopi">
            <?php if (isset($galat['nama_kategori'])): ?><div class="errt"><?= esc($galat['nama_kategori']) ?></div><?php endif ?>
        </div>
        <button class="btn bp" type="submit" style="margin-top:24px">+ Tambah kategori</button>
    </form>
    <div class="tbl">
        <div class="tr th"><div class="c1">Kategori</div><div class="c2 num">Jumlah menu</div><div class="c1 cr">Aksi</div></div>
        <?php foreach ($kategori as $k): ?>
            <div class="tr">
                <div class="c1 b"><?= esc($k['nama_kategori']) ?></div>
                <div class="c2 num"><?= (int) $k['jumlah_menu'] ?> menu</div>
                <div class="c1 row gap8" style="justify-content:flex-end">
                    <form class="row gap8" method="post" action="<?= site_url('owner/kategori/' . (int) $k['id_kategori'] . '/ubah') ?>"><?= csrf_field() ?>
                        <input name="nama_kategori" class="inp" style="min-height:36px;padding:7px 10px;width:160px" maxlength="50" value="<?= esc($k['nama_kategori']) ?>" aria-label="Ubah nama kategori <?= esc($k['nama_kategori'], 'attr') ?>">
                        <button class="btn bo sm" type="submit">Simpan</button>
                    </form>
                    <form class="sebaris" method="post" action="<?= site_url('owner/kategori/' . (int) $k['id_kategori'] . '/hapus') ?>" onsubmit="return confirm('Hapus kategori <?= esc($k['nama_kategori'], 'js') ?>?')"><?= csrf_field() ?>
                        <button class="btn bo sm teks-bahaya" type="submit" <?= (int) $k['jumlah_menu'] > 0 ? 'disabled title="Masih berisi menu"' : '' ?>>Hapus</button>
                    </form>
                </div>
            </div>
        <?php endforeach ?>
    </div>
    <div class="note">Kategori yang masih berisi menu tidak dapat dihapus. Pindahkan menunya ke kategori lain terlebih dahulu.</div>
<?php endif ?>
<?= $this->endSection() ?>
