<?= $this->extend('layouts/app') ?>
<?= $this->section('judul') ?>Akun Staf<?= $this->endSection() ?>
<?= $this->section('subjudul') ?>Buat dan kelola akun waiter dan barista.<?= $this->endSection() ?>

<?php /* S-17: daftar akun staf (FR-19, UC20) */ ?>
<?= $this->section('isi') ?>
<div class="row" style="justify-content:flex-end"><a class="btn bp" href="<?= site_url('owner/akun/baru') ?>">+ Tambah akun</a></div>
<div class="tbl">
    <div class="tr th"><div class="c1">Nama</div><div class="c2">Peran</div><div class="c2">Username</div><div class="c2">Status</div><div class="c1 cr">Aksi</div></div>
    <?php foreach ($akun as $a): $aktif = pg_bool($a['aktif']); $owner = $a['peran'] === 'owner'; ?>
        <div class="tr">
            <div class="c1 row gap8"><span class="av" style="width:30px;height:30px;font-size:12px"><?= esc(strtoupper(mb_substr($a['nama'], 0, 1))) ?></span><b><?= esc($a['nama']) ?></b><?= (int) $a['id_pengguna'] === $idSaya ? ' <span class="mut">(Anda)</span>' : '' ?></div>
            <div class="c2"><?= esc(\App\Enums\Peran::from($a['peran'])->label()) ?></div>
            <div class="c2 kode"><?= esc($a['username']) ?></div>
            <div class="c2"><span class="badge <?= $aktif ? 'b-done' : 'b-neu' ?>"><?= $aktif ? 'Aktif' : 'Nonaktif' ?></span></div>
            <div class="c1 row gap8" style="justify-content:flex-end">
                <?php if ($owner): ?>
                    <span class="mut" style="font-size:12px">Akun owner</span>
                <?php else: ?>
                    <details class="lipat">
                        <summary class="btn bo sm">Atur ulang kata sandi</summary>
                        <form method="post" action="<?= site_url('owner/akun/' . (int) $a['id_pengguna'] . '/sandi') ?>" class="row gap8" style="margin-top:8px"><?= csrf_field() ?>
                            <input name="kata_sandi" type="password" minlength="8" maxlength="72" class="inp" style="min-height:36px;padding:7px 10px;width:170px" placeholder="Kata sandi baru" autocomplete="new-password" aria-label="Kata sandi baru untuk <?= esc($a['username'], 'attr') ?>">
                            <button class="btn bp sm" type="submit">Simpan</button>
                        </form>
                    </details>
                    <form class="sebaris" method="post" action="<?= site_url('owner/akun/' . (int) $a['id_pengguna'] . '/status') ?>" <?= $aktif ? 'onsubmit="return confirm(\'Nonaktifkan akun ' . esc($a['username'], 'js') . '? Akun tidak dapat login lagi.\')"' : '' ?>><?= csrf_field() ?>
                        <button class="btn bo sm <?= $aktif ? 'teks-bahaya' : '' ?>" type="submit"><?= $aktif ? 'Nonaktifkan' : 'Aktifkan' ?></button>
                    </form>
                <?php endif ?>
            </div>
        </div>
    <?php endforeach ?>
</div>
<div class="note">Akun tidak dihapus karena riwayat pesanan dan pembayaran merujuk ke akun tersebut. Akun nonaktif langsung tidak dapat membuka halaman apa pun, termasuk bila sedang login.</div>
<?= $this->endSection() ?>
