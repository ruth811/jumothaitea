<?php
$edit ??= null;
$galat = session('errors') ?? [];
$jenisLama = old('jenis_pesanan') ?: ($edit['jenis_pesanan'] ?? 'dine-in');
$mejaLama = old('nomor_meja') ?? ($edit['nomor_meja'] ?? '');
$platformLama = old('platform') ?: ($edit['platform'] ?? '');
$lama = old('item') ?: ($edit ? array_column($edit['detail'], 'jumlah', 'id_menu') : []);
?>
<?= $this->extend('layouts/app') ?>
<?= $this->section('judul') ?><?= $edit ? 'Ubah Pesanan' : 'Catat Pesanan' ?><?= $this->endSection() ?>
<?= $this->section('subjudul') ?><?= $edit ? 'Pesanan #' . esc($edit['kode_pesanan']) . ' masih menunggu, jadi item dan jenisnya masih bisa diubah.' : 'Pilih menu dan jumlah, tentukan jenis pesanan, lalu kirim ke barista.' ?><?= $this->endSection() ?>

<?php /* S-02: Waiter catat pesanan (FR-05, FR-06) */ ?>
<?= $this->section('isi') ?>
<form method="post" action="<?= site_url($edit ? 'waiter/pesanan/' . (int) $edit['id_pesanan'] . '/ubah' : 'waiter/pesanan') ?>" id="form-pesanan" class="col gap16">
    <?= csrf_field() ?>

    <div class="card col gap16">
        <div>
            <span class="lbl">Jenis pesanan</span>
            <div class="seg">
                <?php foreach ($jenisPesanan as $j): ?>
                    <label>
                        <input type="radio" name="jenis_pesanan" value="<?= esc($j->value) ?>" <?= $jenisLama === $j->value ? 'checked' : '' ?>>
                        <span><?= esc($j->label()) ?></span>
                    </label>
                <?php endforeach ?>
            </div>
            <?php if (isset($galat['jenis_pesanan'])): ?><div class="errt"><?= esc($galat['jenis_pesanan']) ?></div><?php endif ?>
        </div>

        <div id="blok-meja">
            <label class="lbl" for="nomor_meja">Nomor meja</label>
            <input id="nomor_meja" name="nomor_meja" maxlength="10" class="inp <?= isset($galat['nomor_meja']) ? 'err' : '' ?>" value="<?= esc($mejaLama) ?>" style="max-width:160px">
            <?php if (isset($galat['nomor_meja'])): ?><div class="errt"><?= esc($galat['nomor_meja']) ?></div><?php endif ?>
        </div>

        <div id="blok-platform" hidden>
            <label class="lbl" for="platform">Platform pesan-antar</label>
            <select id="platform" name="platform" class="inp <?= isset($galat['platform']) ? 'err' : '' ?>" style="max-width:240px">
                <option value="">Pilih platform</option>
                <?php foreach ($platform as $p): ?>
                    <option value="<?= esc($p->value) ?>" <?= $platformLama === $p->value ? 'selected' : '' ?>><?= esc($p->value) ?></option>
                <?php endforeach ?>
            </select>
            <?php if (isset($galat['platform'])): ?><div class="errt"><?= esc($galat['platform']) ?></div><?php endif ?>
        </div>
    </div>

    <?php if (isset($galat['item'])): ?><div class="alert a-bad"><?= esc($galat['item']) ?></div><?php endif ?>

    <?php foreach ($kategori as $k): ?>
        <div class="col gap8">
            <div class="over"><?= esc($k['nama_kategori']) ?></div>
            <div class="menu-grid">
            <?php foreach ($k['menu'] as $m): ?>
                <div class="kartu-menu">
                    <img class="kartu-menu-gambar" src="<?= gambar_kategori($k['nama_kategori']) ?>" alt="" loading="lazy">
                    <div class="kartu-menu-isi">
                        <div class="b"><?= esc($m['nama_menu']) ?></div>
                        <div class="mut" style="font-size:12px"><?= esc($k['nama_kategori']) ?></div>
                        <div class="b harga"><?= rupiah($m['harga']) ?></div>
                    </div>
                    <div class="qty">
                        <button type="button" class="qb" data-aksi="kurang" aria-label="Kurangi <?= esc($m['nama_menu'], 'attr') ?>">−</button>
                        <input class="inp" type="number" min="0" max="99" name="item[<?= (int) $m['id_menu'] ?>]"
                               value="<?= (int) ($lama[$m['id_menu']] ?? 0) ?>" data-harga="<?= (int) $m['harga'] ?>" aria-label="Jumlah <?= esc($m['nama_menu'], 'attr') ?>">
                        <button type="button" class="qb p" data-aksi="tambah" aria-label="Tambah <?= esc($m['nama_menu'], 'attr') ?>">+</button>
                    </div>
                </div>
            <?php endforeach ?>
            </div>
        </div>
    <?php endforeach ?>

    <div class="sticky-total">
        <div><span class="mut" id="jumlah-item">0 item</span> &nbsp; <span class="b" id="total-tampil">Rp0</span></div>
        <div class="row gap8"><?php if ($edit): ?><a class="btn bo" href="<?= site_url('waiter/pesanan') ?>">Batal ubah</a><?php endif ?>
        <button class="btn bp" type="submit"><?= $edit ? 'Simpan perubahan' : 'Kirim ke barista' ?></button></div>
    </div>
</form>
<?= $this->endSection() ?>

<?= $this->section('skrip') ?>
<script>
(function () {
    var form = document.getElementById('form-pesanan');
    var inputs = form.querySelectorAll('input[data-harga]');
    var rupiah = function (n) { return 'Rp' + n.toLocaleString('id-ID'); };

    function hitung() {
        var total = 0, item = 0;
        inputs.forEach(function (i) {
            var q = Math.max(0, parseInt(i.value, 10) || 0);
            total += q * parseInt(i.dataset.harga, 10);
            item += q;
        });
        document.getElementById('total-tampil').textContent = rupiah(total);
        document.getElementById('jumlah-item').textContent = item + ' item';
    }

    form.addEventListener('click', function (e) {
        var tombol = e.target.closest('[data-aksi]');
        if (!tombol) return;
        var i = tombol.parentElement.querySelector('input');
        var q = Math.max(0, parseInt(i.value, 10) || 0);
        i.value = tombol.dataset.aksi === 'tambah' ? Math.min(99, q + 1) : Math.max(0, q - 1);
        hitung();
    });
    form.addEventListener('input', hitung);

    // Nomor meja hanya untuk dine-in, platform hanya untuk delivery (FR-06).
    function aturJenis() {
        var jenis = form.querySelector('input[name=jenis_pesanan]:checked');
        jenis = jenis ? jenis.value : 'dine-in';
        document.getElementById('blok-meja').hidden = jenis !== 'dine-in';
        document.getElementById('blok-platform').hidden = jenis !== 'delivery';
    }
    form.querySelectorAll('input[name=jenis_pesanan]').forEach(function (r) { r.addEventListener('change', aturJenis); });

    aturJenis();
    hitung();
})();
</script>
<?= $this->endSection() ?>
