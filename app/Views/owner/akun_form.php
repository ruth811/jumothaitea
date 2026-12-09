<?php $galat = session('errors') ?? []; $peranLama = old('peran') ?: 'waiter'; ?>
<?= $this->extend('layouts/app') ?>
<?= $this->section('judul') ?>Tambah Akun Staf<?= $this->endSection() ?>
<?= $this->section('subjudul') ?>Akun untuk waiter atau barista. Sampaikan kata sandi secara langsung.<?= $this->endSection() ?>

<?php /* S-18: form tambah akun (FR-19) */ ?>
<?= $this->section('isi') ?>
<form method="post" action="<?= site_url('owner/akun') ?>" class="card col gap16" style="max-width:560px" autocomplete="off">
    <?= csrf_field() ?>
    <div>
        <label class="lbl" for="nama">Nama</label>
        <input id="nama" name="nama" maxlength="100" class="inp <?= isset($galat['nama']) ? 'err' : '' ?>" value="<?= esc(old('nama')) ?>">
        <?php if (isset($galat['nama'])): ?><div class="errt"><?= esc($galat['nama']) ?></div><?php endif ?>
    </div>
    <div>
        <span class="lbl">Peran</span>
        <div class="seg">
            <label><input type="radio" name="peran" value="waiter" <?= $peranLama === 'waiter' ? 'checked' : '' ?>><span>Waiter</span></label>
            <label><input type="radio" name="peran" value="barista" <?= $peranLama === 'barista' ? 'checked' : '' ?>><span>Barista</span></label>
        </div>
        <?php if (isset($galat['peran'])): ?><div class="errt"><?= esc($galat['peran']) ?></div><?php endif ?>
    </div>
    <div>
        <label class="lbl" for="username">Username</label>
        <input id="username" name="username" maxlength="30" class="inp <?= isset($galat['username']) ? 'err' : '' ?>" value="<?= esc(old('username')) ?>" autocomplete="off">
        <?php if (isset($galat['username'])): ?><div class="errt"><?= esc($galat['username']) ?></div><?php else: ?><div class="mut" style="font-size:12px;margin-top:4px">4–30 karakter: huruf kecil, angka, titik, atau garis bawah.</div><?php endif ?>
    </div>
    <div>
        <label class="lbl" for="kata_sandi">Kata sandi</label>
        <input id="kata_sandi" name="kata_sandi" type="password" maxlength="72" class="inp <?= isset($galat['kata_sandi']) ? 'err' : '' ?>" autocomplete="new-password">
        <?php if (isset($galat['kata_sandi'])): ?><div class="errt"><?= esc($galat['kata_sandi']) ?></div><?php else: ?><div class="mut" style="font-size:12px;margin-top:4px">Minimal 8 karakter, memuat huruf dan angka.</div><?php endif ?>
    </div>
    <div class="row gap8">
        <a class="btn bo" href="<?= site_url('owner/akun') ?>">Batal</a>
        <button class="btn bp grow" type="submit">Simpan akun</button>
    </div>
</form>
<?= $this->endSection() ?>
