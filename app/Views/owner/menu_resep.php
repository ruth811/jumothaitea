<?php
$keBaris = static fn (array $daftar): array => array_map(static fn ($r) => [$r['id_bahan'], angka_input($r['takaran'])], $daftar);
$baris = old('id_bahan') !== null ? array_map(null, (array) old('id_bahan'), (array) old('takaran')) : $keBaris($resep);
$barisKemasan = old('id_bahan') !== null ? array_map(null, (array) old('kemasan_id'), (array) old('kemasan_takaran')) : $keBaris($kemasan);
if ($baris === []) {
    $baris = [['', '']];
}
if ($barisKemasan === []) {
    $barisKemasan = [['', '']];
}
// Bahan bersatuan pcs (cup, tutup, pipet, box) ditaruh paling atas di pilihan kemasan.
$bahanKemasan = $bahan;
usort($bahanKemasan, static fn ($a, $b) => [$a['satuan'] !== 'pcs', $a['nama_bahan']] <=> [$b['satuan'] !== 'pcs', $b['nama_bahan']]);
?>
<?= $this->extend('layouts/app') ?>
<?= $this->section('judul') ?>Atur Resep<?= $this->endSection() ?>
<?= $this->section('subjudul') ?><?= esc($menu['nama_menu']) ?> · takaran bahan dan kemasan untuk 1 porsi<?= $this->endSection() ?>

<?php /* Revisi dosen: resep menu. Setiap pesanan masuk antrean mengurangi stok sebesar jumlah porsi x takaran.
   Kemasan bawa pulang hanya dipakai untuk pesanan takeaway dan delivery. */ ?>
<?= $this->section('isi') ?>
<form method="post" action="<?= site_url('owner/menu/' . (int) $menu['id_menu'] . '/resep') ?>" class="card col gap16" style="max-width:760px">
<?= csrf_field() ?>
<div class="note">Isi bahan yang dipakai untuk membuat 1 porsi <b><?= esc($menu['nama_menu']) ?></b> beserta takarannya, dalam satuan bahan tersebut. Pesanan 2 porsi memakai 2 kali takaran. Perubahan resep hanya berlaku untuk pesanan berikutnya.</div>

<div class="col gap8">
<div class="b">1. Bahan resep <span class="mut" style="font-weight:400">· dipakai untuk semua pesanan</span></div>
<div class="col gap8 daftar-baris" id="baris-resep" data-nama="id_bahan[]" data-nama-takaran="takaran[]">
<?php foreach ($baris as [$idB, $tak]): ?>
<div class="row gap8 baris" style="align-items:center;flex-wrap:wrap">
<select name="id_bahan[]" class="inp" style="flex:2;min-width:200px" aria-label="Bahan">
<option value="">Pilih bahan</option>
<?php foreach ($bahan as $b): ?><option value="<?= (int) $b['id_bahan'] ?>" data-satuan="<?= esc($b['satuan'], 'attr') ?>" <?= (string) $idB === (string) $b['id_bahan'] ? 'selected' : '' ?>><?= esc($b['nama_bahan']) ?> (<?= esc($b['satuan']) ?>)</option><?php endforeach ?>
</select>
<input name="takaran[]" type="number" min="0" step="0.001" class="inp" style="flex:1;min-width:110px" placeholder="Takaran" value="<?= esc((string) $tak) ?>" aria-label="Takaran per porsi">
<span class="mut satuan" style="min-width:56px"></span>
<button type="button" class="btn bo sm teks-bahaya hapus-baris">Hapus</button>
</div>
<?php endforeach ?>
</div>
<div><button type="button" class="btn bo sm tambah" data-untuk="baris-resep" id="tambah-baris">+ Tambah bahan</button></div>
</div>

<div class="col gap8" style="border-top:1px solid var(--line, #e5e5e5);padding-top:16px">
<div class="b">2. Kemasan bawa pulang <span class="mut" style="font-weight:400">· hanya dipakai pesanan <b>takeaway</b> dan <b>delivery</b></span></div>
<div class="mut" style="font-size:12px">Contoh minuman panas: Cup kertas panas 1, Tutup cup panas 1, Pipet kecil 1. Minuman dingin: Cup plastik dingin 1, Tutup cup dingin 1, Sedotan 1. Pesanan dine-in tidak mengurangi stok kemasan. Kantong plastik dihitung sekali per pesanan (bukan per porsi), diatur di <a class="acc" href="<?= site_url('owner/menu?tab=kemasan') ?>">Kelola menu &rsaquo; Kemasan bawa pulang</a>.</div>
<div class="col gap8 daftar-baris" id="baris-kemasan">
<?php foreach ($barisKemasan as [$idB, $tak]): ?>
<div class="row gap8 baris" style="align-items:center;flex-wrap:wrap">
<select name="kemasan_id[]" class="inp" style="flex:2;min-width:200px" aria-label="Kemasan">
<option value="">Pilih kemasan</option>
<?php foreach ($bahanKemasan as $b): ?><option value="<?= (int) $b['id_bahan'] ?>" data-satuan="<?= esc($b['satuan'], 'attr') ?>" <?= (string) $idB === (string) $b['id_bahan'] ? 'selected' : '' ?>><?= esc($b['nama_bahan']) ?> (<?= esc($b['satuan']) ?>)</option><?php endforeach ?>
</select>
<input name="kemasan_takaran[]" type="number" min="0" step="0.001" class="inp" style="flex:1;min-width:110px" placeholder="Jumlah" value="<?= esc((string) $tak) ?>" aria-label="Jumlah kemasan per porsi">
<span class="mut satuan" style="min-width:56px"></span>
<button type="button" class="btn bo sm teks-bahaya hapus-baris">Hapus</button>
</div>
<?php endforeach ?>
</div>
<div><button type="button" class="btn bo sm tambah" data-untuk="baris-kemasan" id="tambah-kemasan">+ Tambah kemasan</button></div>
</div>

<div class="mut" style="font-size:12px">Contoh resep: Caffe Latte = Kopi bubuk 0,018 kg, Susu UHT 0,15 liter, Gula pasir 0,008 kg. Untuk bahan per bungkus, pilih bahan bersatuan "sachet" dan isi takaran 1. Mengosongkan semua baris berarti menu ini tidak mengurangi stok. Kemasan baru (mis. paper bag) ditambahkan dulu di halaman Stok bahan dengan satuan pcs.</div>
<div class="row gap8">
<a class="btn bo" href="<?= site_url('owner/menu') ?>">Batal</a>
<button class="btn bp grow" type="submit">Simpan resep</button>
</div>
</form>
<?= $this->endSection() ?>

<?= $this->section('skrip') ?>
<script>
(function () {
function satuan(baris) {
var o = baris.querySelector('select').selectedOptions[0];
baris.querySelector('.satuan').textContent = o && o.dataset.satuan ? o.dataset.satuan : '';
}
function kosongkan(b) { b.querySelector('select').value = ''; b.querySelector('input').value = ''; satuan(b); }
document.querySelectorAll('.daftar-baris').forEach(function (wadah) {
wadah.addEventListener('change', function (e) { if (e.target.tagName === 'SELECT') satuan(e.target.closest('.baris')); });
wadah.addEventListener('click', function (e) {
if (!e.target.classList.contains('hapus-baris')) return;
var b = e.target.closest('.baris');
if (wadah.children.length > 1) { b.remove(); } else { kosongkan(b); }
});
wadah.querySelectorAll('.baris').forEach(satuan);
});
document.querySelectorAll('.tambah').forEach(function (tombol) {
tombol.addEventListener('click', function () {
var wadah = document.getElementById(tombol.dataset.untuk);
var b = wadah.children[0].cloneNode(true);
kosongkan(b);
wadah.appendChild(b);
});
});
})();
</script>
<?= $this->endSection() ?>
