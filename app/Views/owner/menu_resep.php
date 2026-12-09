<?php $baris = old('id_bahan') !== null ? array_map(null, (array) old('id_bahan'), (array) old('takaran')) : array_map(static fn ($r) => [$r['id_bahan'], angka_input($r['takaran'])], $resep); if ($baris === []) { $baris = [['', '']]; } ?>
<?= $this->extend('layouts/app') ?>
<?= $this->section('judul') ?>Atur Resep<?= $this->endSection() ?>
<?= $this->section('subjudul') ?><?= esc($menu['nama_menu']) ?> · takaran bahan untuk 1 porsi<?= $this->endSection() ?>

<?php /* Revisi dosen: resep menu. Setiap pesanan masuk antrean mengurangi stok sebesar jumlah porsi x takaran. */ ?>
<?= $this->section('isi') ?>
<form method="post" action="<?= site_url('owner/menu/' . (int) $menu['id_menu'] . '/resep') ?>" class="card col gap16" style="max-width:720px">
<?= csrf_field() ?>
<div class="note">Isi bahan yang dipakai untuk membuat 1 porsi <b><?= esc($menu['nama_menu']) ?></b> beserta takarannya, dalam satuan bahan tersebut. Pesanan 2 porsi memakai 2 kali takaran. Perubahan resep hanya berlaku untuk pesanan berikutnya.</div>
<div class="col gap8" id="baris-resep">
<?php foreach ($baris as [$idB, $tak]): ?>
<div class="row gap8 baris" style="align-items:center;flex-wrap:wrap">
<select name="id_bahan[]" class="inp" style="flex:2;min-width:200px">
<option value="">Pilih bahan</option>
<?php foreach ($bahan as $b): ?><option value="<?= (int) $b['id_bahan'] ?>" data-satuan="<?= esc($b['satuan'], 'attr') ?>" <?= (string) $idB === (string) $b['id_bahan'] ? 'selected' : '' ?>><?= esc($b['nama_bahan']) ?> (<?= esc($b['satuan']) ?>)</option><?php endforeach ?>
</select>
<input name="takaran[]" type="number" min="0" step="0.001" class="inp" style="flex:1;min-width:110px" placeholder="Takaran" value="<?= esc((string) $tak) ?>" aria-label="Takaran per porsi">
<span class="mut satuan" style="min-width:56px"></span>
<button type="button" class="btn bo sm teks-bahaya hapus-baris">Hapus</button>
</div>
<?php endforeach ?>
</div>
<div><button type="button" class="btn bo sm" id="tambah-baris">+ Tambah bahan</button></div>
<div class="mut" style="font-size:12px">Contoh: Caffe Latte = Kopi bubuk 0,018 kg, Susu UHT 0,15 liter, Gula pasir 0,008 kg. Untuk bahan per bungkus, pilih bahan berstatuan "sachet" dan isi takaran 1. Mengosongkan semua baris berarti menu ini tidak mengurangi stok.</div>
<div class="row gap8">
<a class="btn bo" href="<?= site_url('owner/menu') ?>">Batal</a>
<button class="btn bp grow" type="submit">Simpan resep</button>
</div>
</form>
<?= $this->endSection() ?>

<?= $this->section('skrip') ?>
<script>
(function () {
var wadah = document.getElementById('baris-resep');
function satuan(baris) {
var o = baris.querySelector('select').selectedOptions[0];
baris.querySelector('.satuan').textContent = o && o.dataset.satuan ? o.dataset.satuan : '';
}
wadah.addEventListener('change', function (e) { if (e.target.tagName === 'SELECT') satuan(e.target.closest('.baris')); });
wadah.addEventListener('click', function (e) {
if (!e.target.classList.contains('hapus-baris')) return;
var b = e.target.closest('.baris');
if (wadah.children.length > 1) { b.remove(); } else { b.querySelector('select').value = ''; b.querySelector('input').value = ''; satuan(b); }
});
document.getElementById('tambah-baris').addEventListener('click', function () {
var b = wadah.children[0].cloneNode(true);
b.querySelector('select').value = ''; b.querySelector('input').value = ''; satuan(b);
wadah.appendChild(b);
});
wadah.querySelectorAll('.baris').forEach(satuan);
})();
</script>
<?= $this->endSection() ?>
