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
        <a class="<?= $tab === 'kemasan' ? 'aktif' : '' ?>" href="<?= site_url('owner/menu?tab=kemasan') ?>">Kemasan bawa pulang</a>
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
                <div class="c1"><div class="b"><?= esc($m['nama_menu']) ?></div><div class="mut" style="font-size:12px"><?= (int) $m['jumlah_bahan'] > 0 ? (int) $m['jumlah_bahan'] . ' bahan dalam resep' : 'Belum ada resep (stok tidak berkurang)' ?><?= (int) ($m['jumlah_kemasan'] ?? 0) > 0 ? ' · ' . (int) $m['jumlah_kemasan'] . ' kemasan bawa pulang' : '' ?></div></div>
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
<?php elseif ($tab === 'kategori'): ?>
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
<?php else: $kpBaris = $kemasanPesanan !== [] ? array_map(static fn ($r) => [$r['id_bahan'], angka_input($r['jumlah'])], $kemasanPesanan) : [['', '']]; ?>
    <div class="note">Kemasan bawa pulang hanya mengurangi stok untuk pesanan <b>takeaway</b> dan <b>delivery</b>. Ada dua jenis:
        <b>(1) kemasan per pesanan</b>, misalnya 1 kantong plastik untuk satu pesanan berapa pun itemnya, diatur di bawah ini; dan
        <b>(2) kemasan per porsi</b>, misalnya cup, tutup, pipet, box, diatur lewat tombol Atur resep pada tiap menu.</div>
    <form method="post" action="<?= site_url('owner/menu/kemasan-pesanan') ?>" class="card col gap12" style="max-width:760px"><?= csrf_field() ?>
        <div class="b">Kemasan per pesanan <span class="mut" style="font-weight:400">· dipakai sekali untuk setiap pesanan takeaway/delivery</span></div>
        <div class="col gap8 daftar-baris" id="baris-kp">
            <?php foreach ($kpBaris as [$idB, $jml]): ?>
                <div class="row gap8 baris" style="align-items:center;flex-wrap:wrap">
                    <select name="kp_id[]" class="inp" style="flex:2;min-width:200px" aria-label="Kemasan per pesanan">
                        <option value="">Pilih kemasan</option>
                        <?php foreach ($bahan as $b): ?><option value="<?= (int) $b['id_bahan'] ?>" data-satuan="<?= esc($b['satuan'], 'attr') ?>" <?= (string) $idB === (string) $b['id_bahan'] ? 'selected' : '' ?>><?= esc($b['nama_bahan']) ?> (<?= esc($b['satuan']) ?>)</option><?php endforeach ?>
                    </select>
                    <input name="kp_jumlah[]" type="number" min="0" step="0.001" class="inp" style="flex:1;min-width:110px" placeholder="Jumlah" value="<?= esc((string) $jml) ?>" aria-label="Jumlah per pesanan">
                    <span class="mut satuan" style="min-width:56px"></span>
                    <button type="button" class="btn bo sm teks-bahaya hapus-baris">Hapus</button>
                </div>
            <?php endforeach ?>
        </div>
        <div class="row gap8"><button type="button" class="btn bo sm" id="tambah-kp">+ Tambah kemasan</button><div class="grow"></div><button class="btn bp" type="submit">Simpan kemasan per pesanan</button></div>
        <div class="mut" style="font-size:12px">Contoh: Kantong plastik 1. Barang kemasan baru (mis. paper bag) ditambahkan dulu di halaman Stok bahan dengan satuan pcs.</div>
    </form>
    <div class="col gap8">
        <div class="b">Kemasan per porsi tiap menu</div>
        <div class="tbl">
            <div class="tr th"><div class="c1">Menu</div><div class="c1">Kemasan per porsi (takeaway/delivery)</div><div class="c2 cr">Aksi</div></div>
            <?php foreach ($kemasanMenu as $m): ?>
                <div class="tr">
                    <div class="c1 b"><?= esc($m['nama_menu']) ?></div>
                    <div class="c1"><?= $m['kemasan'] ? esc($m['kemasan']) : '<span class="mut">Belum diatur</span>' ?></div>
                    <div class="c2 cr"><a class="btn bo sm" href="<?= site_url('owner/menu/' . (int) $m['id_menu'] . '/resep') ?>">Atur resep</a></div>
                </div>
            <?php endforeach ?>
        </div>
    </div>
<?php endif ?>
<?= $this->endSection() ?>

<?php if ($tab === 'kemasan'): ?>
<?= $this->section('skrip') ?>
<script>
(function () {
var wadah = document.getElementById('baris-kp');
function satuan(b) { var o = b.querySelector('select').selectedOptions[0]; b.querySelector('.satuan').textContent = o && o.dataset.satuan ? o.dataset.satuan : ''; }
function kosongkan(b) { b.querySelector('select').value = ''; b.querySelector('input').value = ''; satuan(b); }
wadah.addEventListener('change', function (e) { if (e.target.tagName === 'SELECT') satuan(e.target.closest('.baris')); });
wadah.addEventListener('click', function (e) {
if (!e.target.classList.contains('hapus-baris')) return;
var b = e.target.closest('.baris');
if (wadah.children.length > 1) { b.remove(); } else { kosongkan(b); }
});
document.getElementById('tambah-kp').addEventListener('click', function () { var b = wadah.children[0].cloneNode(true); kosongkan(b); wadah.appendChild(b); });
wadah.querySelectorAll('.baris').forEach(satuan);
})();
</script>
<?= $this->endSection() ?>
<?php endif ?>
