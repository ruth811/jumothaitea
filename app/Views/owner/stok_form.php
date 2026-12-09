<?php $galat = session('errors') ?? []; $ubah = $bahan !== null; ?>
<?= $this->extend('layouts/app') ?>
<?= $this->section('judul') ?><?= $ubah ? 'Ubah Stok' : 'Tambah Bahan' ?><?= $this->endSection() ?>
<?= $this->section('subjudul') ?><?= $ubah ? 'Isi stok hasil pengecekan terbaru.' : 'Daftarkan bahan baku baru beserta batas minimumnya.' ?><?= $this->endSection() ?>

<?php /* S-13 (tambah bahan) dan S-14 (ubah stok): FR-14 */ ?>
<?= $this->section('isi') ?>
<form method="post" action="<?= site_url($ubah ? 'owner/stok/' . (int) $bahan['id_bahan'] . '/ubah' : 'owner/stok') ?>" class="card col gap16" style="max-width:560px">
    <?= csrf_field() ?>
    <?php if ($ubah): ?>
        <div class="row" style="justify-content:space-between"><span class="over">Bahan</span><span class="b"><?= esc($bahan['nama_bahan']) ?></span></div>
        <div class="row" style="justify-content:space-between"><span class="over">Stok saat ini</span><span class="big" style="font-size:22px"><?= angka($bahan['stok']) ?> <?= esc($bahan['satuan']) ?></span></div>
    <?php else: ?>
        <div>
            <label class="lbl" for="nama_bahan">Nama bahan</label>
            <input id="nama_bahan" name="nama_bahan" maxlength="100" class="inp <?= isset($galat['nama_bahan']) ? 'err' : '' ?>" value="<?= esc(old('nama_bahan')) ?>" placeholder="mis. Bubuk thai tea">
            <?php if (isset($galat['nama_bahan'])): ?><div class="errt"><?= esc($galat['nama_bahan']) ?></div><?php endif ?>
        </div>
        <div>
            <label class="lbl" for="satuan">Satuan</label>
            <input id="satuan" name="satuan" maxlength="20" class="inp <?= isset($galat['satuan']) ? 'err' : '' ?>" value="<?= esc(old('satuan')) ?>" placeholder="gram, ml, pcs, liter">
            <?php if (isset($galat['satuan'])): ?><div class="errt"><?= esc($galat['satuan']) ?></div><?php endif ?>
        </div>
    <?php endif ?>
    <div>
        <label class="lbl" for="stok"><?= $ubah ? 'Stok baru' : 'Stok awal' ?></label>
        <input id="stok" name="stok" type="number" min="0" step="0.001" class="inp <?= isset($galat['stok']) ? 'err' : '' ?>" value="<?= esc(old('stok') ?? ($ubah ? angka_input($bahan['stok']) : '')) ?>">
        <?php if (isset($galat['stok'])): ?><div class="errt"><?= esc($galat['stok']) ?></div><?php endif ?>
    </div>
    <div>
        <label class="lbl" for="batas_minimum">Batas minimum</label>
        <input id="batas_minimum" name="batas_minimum" type="number" min="0" step="0.001" class="inp <?= isset($galat['batas_minimum']) ? 'err' : '' ?>" value="<?= esc(old('batas_minimum') ?? ($ubah ? angka_input($bahan['batas_minimum']) : '')) ?>">
        <?php if (isset($galat['batas_minimum'])): ?><div class="errt"><?= esc($galat['batas_minimum']) ?></div><?php else: ?><div class="mut" style="font-size:12px;margin-top:4px">Tanda "hampir habis" muncul bila stok sama dengan atau di bawah angka ini.</div><?php endif ?>
    </div>
    <div class="row gap8">
        <a class="btn bo" href="<?= site_url('owner/stok') ?>">Batal</a>
        <button class="btn bp grow" type="submit"><?= $ubah ? 'Simpan stok' : 'Simpan bahan' ?></button>
    </div>
</form>
<?= $this->endSection() ?>
