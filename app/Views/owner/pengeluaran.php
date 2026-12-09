<?php
$galat = session('errors') ?? [];
$katLama = old('kategori') ?: 'bahan baku';
$label = ['bahan baku' => 'Bahan baku', 'operasional' => 'Operasional', 'lainnya' => 'Lainnya'];
$sebelum = date('Y-m', strtotime($bulan . '-01 -1 month'));
$sesudah = date('Y-m', strtotime($bulan . '-01 +1 month'));
?>
<?= $this->extend('layouts/app') ?>
<?= $this->section('judul') ?>Pengeluaran<?= $this->endSection() ?>
<?= $this->section('subjudul') ?>Catat pengeluaran operasional dan pembelian bahan baku.<?= $this->endSection() ?>

<?php /* S-15: form pengeluaran dan riwayat (FR-16, UC18) */ ?>
<?= $this->section('isi') ?>
<div class="kolom-dua">
    <form method="post" action="<?= site_url('owner/pengeluaran') ?>" id="form-keluar" class="card col gap16">
        <?= csrf_field() ?>
        <div class="b">Catat pengeluaran</div>
        <div>
            <label class="lbl" for="tanggal">Tanggal</label>
            <input id="tanggal" name="tanggal" type="date" max="<?= date('Y-m-d') ?>" class="inp <?= isset($galat['tanggal']) ? 'err' : '' ?>" value="<?= esc(old('tanggal') ?? date('Y-m-d')) ?>">
            <?php if (isset($galat['tanggal'])): ?><div class="errt"><?= esc($galat['tanggal']) ?></div><?php endif ?>
        </div>
        <div>
            <span class="lbl">Kategori</span>
            <div class="seg">
                <?php foreach ($label as $v => $l): ?>
                    <label><input type="radio" name="kategori" value="<?= $v ?>" <?= $katLama === $v ? 'checked' : '' ?>><span><?= $l ?></span></label>
                <?php endforeach ?>
            </div>
            <?php if (isset($galat['kategori'])): ?><div class="errt"><?= esc($galat['kategori']) ?></div><?php endif ?>
        </div>
        <div id="blok-bahan" class="row gap12" style="align-items:flex-start">
            <div class="grow">
                <label class="lbl" for="id_bahan">Bahan yang dibeli</label>
                <select id="id_bahan" name="id_bahan" class="inp <?= isset($galat['id_bahan']) ? 'err' : '' ?>">
                    <option value="">Pilih bahan</option>
                    <?php foreach ($bahan as $b): ?>
                        <option value="<?= (int) $b['id_bahan'] ?>" data-satuan="<?= esc($b['satuan'], 'attr') ?>" <?= (string) old('id_bahan') === (string) $b['id_bahan'] ? 'selected' : '' ?>><?= esc($b['nama_bahan']) ?> (<?= angka($b['stok']) ?> <?= esc($b['satuan']) ?>)</option>
                    <?php endforeach ?>
                </select>
                <?php if (isset($galat['id_bahan'])): ?><div class="errt"><?= esc($galat['id_bahan']) ?></div><?php endif ?>
            </div>
            <div style="width:150px">
                <label class="lbl" for="jumlah_bahan">Jumlah dibeli <span id="satuan-bahan"></span></label>
                <input id="jumlah_bahan" name="jumlah_bahan" type="number" min="0" step="0.01" class="inp <?= isset($galat['jumlah_bahan']) ? 'err' : '' ?>" value="<?= esc(old('jumlah_bahan')) ?>">
                <?php if (isset($galat['jumlah_bahan'])): ?><div class="errt"><?= esc($galat['jumlah_bahan']) ?></div><?php endif ?>
            </div>
        </div>
        <div>
            <label class="lbl" for="keterangan">Keterangan</label>
            <input id="keterangan" name="keterangan" maxlength="255" class="inp <?= isset($galat['keterangan']) ? 'err' : '' ?>" value="<?= esc(old('keterangan')) ?>" placeholder="mis. Bayar listrik November">
            <?php if (isset($galat['keterangan'])): ?><div class="errt"><?= esc($galat['keterangan']) ?></div><?php endif ?>
        </div>
        <div>
            <label class="lbl" for="nominal">Nominal (Rp)</label>
            <input id="nominal" name="nominal" type="number" min="1" step="1" inputmode="numeric" class="inp <?= isset($galat['nominal']) ? 'err' : '' ?>" value="<?= esc(old('nominal')) ?>">
            <?php if (isset($galat['nominal'])): ?><div class="errt"><?= esc($galat['nominal']) ?></div><?php endif ?>
        </div>
        <div class="note" id="catatan-bahan">Pembelian bahan baku otomatis menambah stok bahan yang dipilih.</div>
        <button class="btn bp full" type="submit">Simpan pengeluaran</button>
    </form>

    <div class="col gap12">
        <div class="row" style="justify-content:space-between">
            <div class="row gap8">
                <a class="btn bo sm" href="<?= site_url('owner/pengeluaran?bulan=' . $sebelum) ?>" aria-label="Bulan sebelumnya">‹</a>
                <span class="b"><?= nama_bulan($bulan) ?></span>
                <?php if ($bulan < date('Y-m')): ?><a class="btn bo sm" href="<?= site_url('owner/pengeluaran?bulan=' . $sesudah) ?>" aria-label="Bulan berikutnya">›</a><?php endif ?>
            </div>
            <div class="row gap8"><span class="mut">Total</span><span class="big" style="font-size:22px"><?= rupiah($total) ?></span></div>
        </div>
        <div class="tbl">
            <div class="tr th"><div class="c2">Tanggal</div><div class="c1">Keterangan</div><div class="c2">Kategori</div><div class="c2 num">Nominal</div></div>
            <?php if ($riwayat === []): ?><div class="tr mut">Belum ada pengeluaran pada bulan ini.</div><?php endif ?>
            <?php foreach ($riwayat as $r): ?>
                <div class="tr">
                    <div class="c2"><?= tanggal_singkat($r['tanggal'], false) ?></div>
                    <div class="c1">
                        <?= esc($r['keterangan'] ?: ($r['nama_bahan'] ? 'Beli ' . $r['nama_bahan'] : '-')) ?>
                        <?php if ($r['nama_bahan']): ?><div class="mut" style="font-size:12px">+<?= angka($r['jumlah']) ?> <?= esc($r['satuan']) ?> <?= esc($r['nama_bahan']) ?></div><?php endif ?>
                    </div>
                    <div class="c2"><span class="badge b-neu"><?= $label[$r['kategori']] ?? esc($r['kategori']) ?></span></div>
                    <div class="c2 num b"><?= rupiah($r['nominal']) ?></div>
                </div>
            <?php endforeach ?>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('skrip') ?>
<script>
(function () {
    var f = document.getElementById('form-keluar'), pilih = document.getElementById('id_bahan');
    function atur() {
        var bahan = f.querySelector('input[name=kategori]:checked').value === 'bahan baku';
        document.getElementById('blok-bahan').hidden = !bahan;
        document.getElementById('catatan-bahan').hidden = !bahan;
        document.getElementById('keterangan').placeholder = bahan ? 'Opsional, mis. Beli di Toko Sinar' : 'mis. Bayar listrik November';
        var o = pilih.options[pilih.selectedIndex];
        document.getElementById('satuan-bahan').textContent = o && o.dataset.satuan ? '(' + o.dataset.satuan + ')' : '';
    }
    f.addEventListener('change', atur);
    atur();
})();
</script>
<?= $this->endSection() ?>
