<?php $galat = session('errors') ?? []; $metodeLama = old('metode') ?: 'tunai'; ?>
<?= $this->extend('layouts/app') ?>
<?= $this->section('judul') ?>Catat Pembayaran<?= $this->endSection() ?>
<?= $this->section('subjudul') ?>Pesanan #<?= esc($pesanan['kode_pesanan']) ?> · <?= esc(ringkasan_jenis($pesanan)) ?><?= $this->endSection() ?>

<?php /* S-06 (tunai), S-07 (error uang kurang), S-08 (transfer/QRIS belum masuk): FR-11, FR-12 */ ?>
<?= $this->section('isi') ?>
<form method="post" action="<?= site_url('owner/pembayaran/pesanan/' . (int) $pesanan['id_pesanan']) ?>" id="form-bayar" class="card col gap16" style="max-width:640px" data-total="<?= (int) $pesanan['total'] ?>">
    <?= csrf_field() ?>

    <div>
        <?php foreach ($pesanan['detail'] as $d): ?>
            <div class="row" style="justify-content:space-between"><span><?= esc($d['nama_menu']) ?> ×<?= (int) $d['jumlah'] ?></span><span><?= rupiah($d['subtotal']) ?></span></div>
        <?php endforeach ?>
    </div>

    <div class="row" style="justify-content:space-between"><span class="over">Total tagihan</span><span class="big"><?= rupiah($pesanan['total']) ?></span></div>

    <div>
        <span class="lbl">Metode pembayaran</span>
        <div class="seg">
            <?php foreach ($metode as $m): ?>
                <?php if ($m === \App\Enums\MetodePembayaran::Platform && $pesanan['jenis_pesanan'] !== 'delivery') { continue; } ?>
                <label><input type="radio" name="metode" value="<?= esc($m->value) ?>" <?= $metodeLama === $m->value ? 'checked' : '' ?>><span><?= esc($m->label()) ?></span></label>
            <?php endforeach ?>
        </div>
        <?php if (isset($galat['metode'])): ?><div class="errt"><?= esc($galat['metode']) ?></div><?php endif ?>
    </div>

    <div id="blok-tunai">
        <label class="lbl" for="uang_diterima">Uang diterima (Rp)</label>
        <input id="uang_diterima" name="uang_diterima" type="number" min="0" step="1" inputmode="numeric" class="inp <?= isset($galat['uang_diterima']) ? 'err' : '' ?>" value="<?= esc(old('uang_diterima')) ?>">
        <?php if (isset($galat['uang_diterima'])): ?><div class="errt"><?= esc($galat['uang_diterima']) ?></div><?php endif ?>
        <div class="row" style="justify-content:space-between;margin-top:12px"><span class="over">Kembalian</span><span class="b" id="kembalian">Dihitung otomatis</span></div>
    </div>

    <label id="blok-dana" class="row gap8" hidden>
        <input type="checkbox" name="dana_masuk" value="1" <?= old('dana_masuk') ? 'checked' : '' ?>>
        <span>Dana sudah masuk (tandai lunas). Bila tidak dicentang, pembayaran tercatat "belum dikonfirmasi".</span>
    </label>

    <button class="btn bp full" type="submit">Catat pembayaran</button>
</form>
<?= $this->endSection() ?>

<?= $this->section('skrip') ?>
<script>
(function () {
    var form = document.getElementById('form-bayar');
    var total = parseInt(form.dataset.total, 10);
    var uang = document.getElementById('uang_diterima');
    var out = document.getElementById('kembalian');
    var rupiah = function (n) { return 'Rp' + n.toLocaleString('id-ID'); };

    // Pratinjau saja; perhitungan resmi dilakukan server (KembalianCalculator).
    function hitung() {
        var v = parseInt(uang.value, 10);
        if (isNaN(v)) { out.textContent = 'Dihitung otomatis'; return; }
        out.textContent = v >= total ? rupiah(v - total) : 'Uang kurang ' + rupiah(total - v);
    }
    function aturMetode() {
        var m = form.querySelector('input[name=metode]:checked').value;
        document.getElementById('blok-tunai').hidden = m !== 'tunai';
        document.getElementById('blok-dana').hidden = m === 'tunai';
    }
    uang.addEventListener('input', hitung);
    form.querySelectorAll('input[name=metode]').forEach(function (r) { r.addEventListener('change', aturMetode); });
    aturMetode();
    hitung();
})();
</script>
<?= $this->endSection() ?>
