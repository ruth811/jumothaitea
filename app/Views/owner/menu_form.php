<?php
$galat = session('errors') ?? [];
$ubah = $menu !== null;
$nilai = static fn (string $k, $bawaan = '') => old($k) ?? ($menu[$k] ?? $bawaan);
$tersedia = old('nama_menu') !== null ? (bool) old('tersedia') : ($ubah ? pg_bool($menu['tersedia']) : true);
?>
<?= $this->extend('layouts/app') ?>
<?= $this->section('judul') ?><?= $ubah ? 'Ubah Menu' : 'Tambah Menu' ?><?= $this->endSection() ?>
<?= $this->section('subjudul') ?>Harga baru hanya berlaku untuk pesanan berikutnya; pesanan lama tetap memakai harga saat dipesan.<?= $this->endSection() ?>

<?php /* S-11: form menu (FR-10) */ ?>
<?= $this->section('isi') ?>
<form method="post" action="<?= site_url($ubah ? 'owner/menu/' . (int) $menu['id_menu'] . '/ubah' : 'owner/menu') ?>" class="card col gap16" style="max-width:560px">
    <?= csrf_field() ?>
    <div>
        <label class="lbl" for="nama_menu">Nama menu</label>
        <input id="nama_menu" name="nama_menu" maxlength="100" class="inp <?= isset($galat['nama_menu']) ? 'err' : '' ?>" value="<?= esc($nilai('nama_menu')) ?>">
        <?php if (isset($galat['nama_menu'])): ?><div class="errt"><?= esc($galat['nama_menu']) ?></div><?php endif ?>
    </div>
    <div>
        <label class="lbl" for="id_kategori">Kategori</label>
        <select id="id_kategori" name="id_kategori" class="inp <?= isset($galat['id_kategori']) ? 'err' : '' ?>">
            <option value="">Pilih kategori</option>
            <?php foreach ($kategori as $k): ?>
                <option value="<?= (int) $k['id_kategori'] ?>" <?= (string) $nilai('id_kategori') === (string) $k['id_kategori'] ? 'selected' : '' ?>><?= esc($k['nama_kategori']) ?></option>
            <?php endforeach ?>
        </select>
        <?php if (isset($galat['id_kategori'])): ?><div class="errt"><?= esc($galat['id_kategori']) ?></div><?php endif ?>
    </div>
    <div>
        <label class="lbl" for="harga">Harga (Rp)</label>
        <input id="harga" name="harga" type="number" min="1" step="1" inputmode="numeric" class="inp <?= isset($galat['harga']) ? 'err' : '' ?>" value="<?= esc(old('harga') ?? ($ubah ? (int) $menu['harga'] : '')) ?>">
        <?php if (isset($galat['harga'])): ?><div class="errt"><?= esc($galat['harga']) ?></div><?php endif ?>
    </div>
    <label class="row gap8"><input type="checkbox" name="tersedia" value="1" <?= $tersedia ? 'checked' : '' ?>> <span>Tersedia (tampil di halaman pelanggan dan form waiter)</span></label>
    <div class="row gap8">
        <a class="btn bo" href="<?= site_url('owner/menu') ?>">Batal</a>
        <button class="btn bp grow" type="submit"><?= $ubah ? 'Simpan perubahan' : 'Simpan menu' ?></button>
    </div>
</form>
<?= $this->endSection() ?>
