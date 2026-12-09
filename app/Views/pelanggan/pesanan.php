<?php
$galat = session('errors') ?? [];
$jenisLama = old('jenis_pesanan') ?: ($meja ? 'dine-in' : 'takeaway');
$metodeLama = old('metode') ?: 'QRIS';
?>
<?= $this->extend('layouts/pelanggan') ?>
<?= $this->section('judul') ?>Pesanan Anda<?= $this->endSection() ?>

<?php /* S-20 (QRIS) dan S-21 (tunai): ringkasan, jenis pesanan, nomor meja, metode pembayaran (FR-03, FR-20). */ ?>
<?= $this->section('isi') ?>
<form method="post" action="<?= site_url('pesan') ?>" id="form-pesan" class="mbody" style="padding-top:20px">
    <?= csrf_field() ?>
    <div class="row gap12"><a class="qb" style="display:flex;align-items:center;justify-content:center;text-decoration:none;color:inherit" href="<?= site_url('menu' . ($meja ? '?meja=' . rawurlencode($meja) : '')) ?>" aria-label="Kembali ke menu">‹</a><div class="mh" style="font-size:24px">Pesanan Anda</div></div>
    <?php if (isset($galat['item'])): ?><div class="alert a-bad"><?= esc($galat['item']) ?></div><?php endif ?>

    <div>
        <span class="lbl">Jenis pesanan</span>
        <div class="seg">
            <label><input type="radio" name="jenis_pesanan" value="dine-in" <?= $jenisLama === 'dine-in' ? 'checked' : '' ?>><span>Dine-in</span></label>
            <label><input type="radio" name="jenis_pesanan" value="takeaway" <?= $jenisLama === 'takeaway' ? 'checked' : '' ?>><span>Takeaway</span></label>
        </div>
        <?php if (isset($galat['jenis_pesanan'])): ?><div class="errt"><?= esc($galat['jenis_pesanan']) ?></div><?php endif ?>
    </div>
    <div id="blok-meja">
        <label class="lbl" for="nomor_meja">Nomor meja</label>
        <input id="nomor_meja" name="nomor_meja" maxlength="10" class="inp <?= isset($galat['nomor_meja']) ? 'err' : '' ?>" value="<?= esc(old('nomor_meja') ?? $meja) ?>">
        <?php if (isset($galat['nomor_meja'])): ?><div class="errt"><?= esc($galat['nomor_meja']) ?></div><?php else: ?><div class="mut" style="font-size:12px;margin-top:4px">Terisi otomatis dari QR meja.</div><?php endif ?>
    </div>

    <div class="col gap8">
        <?php foreach ($baris as $m): ?>
            <div class="mi">
                <div style="flex:1;min-width:0"><div class="b"><?= esc($m['nama_menu']) ?></div><div class="mut" style="font-size:12px"><?= rupiah($m['harga']) ?></div></div>
                <div class="qty">
                    <button type="button" class="qb" data-aksi="kurang" aria-label="Kurangi">−</button>
                    <input class="inp" type="number" min="0" max="99" name="item[<?= (int) $m['id_menu'] ?>]" value="<?= (int) $m['jumlah'] ?>" data-harga="<?= (int) $m['harga'] ?>" aria-label="Jumlah <?= esc($m['nama_menu'], 'attr') ?>">
                    <button type="button" class="qb p" data-aksi="tambah" aria-label="Tambah">+</button>
                </div>
            </div>
        <?php endforeach ?>
    </div>

    <div>
        <span class="lbl">Metode pembayaran</span>
        <div class="col gap8">
            <label class="pilihan"><input type="radio" name="metode" value="QRIS" <?= $metodeLama === 'QRIS' ? 'checked' : '' ?>><span><b>QRIS</b><br><small class="mut">Bayar sekarang, terverifikasi otomatis.</small></span></label>
            <label class="pilihan"><input type="radio" name="metode" value="tunai" <?= $metodeLama === 'tunai' ? 'checked' : '' ?>><span><b>Tunai</b><br><small class="mut">Bayar ke owner di kasir.</small></span></label>
        </div>
        <?php if (isset($galat['metode'])): ?><div class="errt"><?= esc($galat['metode']) ?></div><?php endif ?>
    </div>
    <div class="note" id="catatan-metode"></div>

    <div class="sticky-total">
        <div><div class="mut" id="jumlah-item">0 item</div><div class="big" id="total-tampil" style="font-size:24px">Rp0</div></div>
        <button class="btn bp" type="submit" id="tombol-kirim">Lanjut bayar QRIS</button>
    </div>
</form>
<?= $this->endSection() ?>

<?= $this->section('skrip') ?>
<script src="<?= base_url('js/jumlah.js') ?>"></script>
<script>
hitungJumlah('form-pesan');
(function () {
    var f = document.getElementById('form-pesan');
    function atur() {
        var jenis = f.querySelector('input[name=jenis_pesanan]:checked').value;
        var metode = f.querySelector('input[name=metode]:checked').value;
        document.getElementById('blok-meja').hidden = jenis !== 'dine-in';
        document.getElementById('tombol-kirim').textContent = metode === 'QRIS' ? 'Lanjut bayar QRIS' : 'Kirim pesanan';
        document.getElementById('catatan-metode').textContent = metode === 'QRIS'
            ? 'Setelah menekan tombol di bawah, kode QRIS tampil dan berlaku 5 menit. Pesanan masuk antrean barista begitu pembayaran berhasil.'
            : 'Setelah pesanan dikirim, tunjukkan kode pesanan ke owner dan bayar tunai di kasir. Pesanan masuk antrean setelah pembayaran dicatat.';
    }
    f.addEventListener('change', atur);
    atur();
})();
</script>
<?= $this->endSection() ?>
