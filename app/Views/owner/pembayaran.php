<?= $this->extend('layouts/app') ?>
<?= $this->section('judul') ?>Pembayaran<?= $this->endSection() ?>
<?= $this->section('subjudul') ?>Catat pembayaran pesanan dan tinjau riwayat transaksi.<?= $this->endSection() ?>

<?php /* S-06 dan S-08: pesanan siap dibayar, pembayaran belum dikonfirmasi, riwayat transaksi (FR-11, FR-13) */ ?>
<?= $this->section('isi') ?>
<div class="b">Siap dibayar <span class="badge b-wait"><?= count($belumDibayar) ?></span></div>
<?php if ($belumDibayar === []): ?>
    <div class="note">Tidak ada pesanan yang menunggu pembayaran.</div>
<?php else: ?>
    <div class="tbl">
        <?php foreach ($belumDibayar as $p): ?>
            <div class="tr">
                <div class="c2 kode">#<?= esc($p['kode_pesanan']) ?></div>
                <div class="c1">
                    <div><?= esc(ringkasan_jenis($p)) ?></div>
                    <div class="mut"><?= esc(implode(', ', array_map(static fn ($d) => $d['nama_menu'] . ' ×' . $d['jumlah'], $p['detail']))) ?></div>
                </div>
                <div class="c2 b"><?= rupiah($p['total']) ?></div>
                <div class="c3 cr"><a class="btn bp sm" href="<?= site_url('owner/pembayaran/pesanan/' . (int) $p['id_pesanan']) ?>">Catat pembayaran</a></div>
            </div>
        <?php endforeach ?>
    </div>
<?php endif ?>

<?php if ($tunaiMandiri !== []): ?>
    <div class="b" style="margin-top:8px">Pesanan pelanggan, bayar tunai di kasir <span class="badge b-wait"><?= count($tunaiMandiri) ?></span></div>
    <div class="tbl">
        <?php foreach ($tunaiMandiri as $p): ?>
            <div class="tr">
                <div class="c2 kode">#<?= esc($p['kode_pesanan']) ?></div>
                <div class="c1">
                    <div><?= esc(ringkasan_jenis($p)) ?> <span class="mut">· Mandiri · <?= waktu_lalu($p['waktu_dibuat']) ?></span></div>
                    <div class="mut"><?= esc(implode(', ', array_map(static fn ($d) => $d['nama_menu'] . ' ×' . $d['jumlah'], $p['detail']))) ?></div>
                </div>
                <div class="c2 b"><?= rupiah($p['total']) ?></div>
                <div class="c3 cr"><a class="btn bp sm" href="<?= site_url('owner/pembayaran/pesanan/' . (int) $p['id_pesanan']) ?>">Catat tunai</a></div>
            </div>
        <?php endforeach ?>
    </div>
    <div class="note">Cocokkan kode pesanan yang ditunjukkan pelanggan. Setelah dicatat lunas, pesanan masuk antrean barista.</div>
<?php endif ?>

<?php if ($belumDikonfirmasi !== []): ?>
    <div class="b" style="margin-top:8px">Belum dikonfirmasi <span class="badge b-wait"><?= count($belumDikonfirmasi) ?></span></div>
    <div class="tbl">
        <?php foreach ($belumDikonfirmasi as $b): ?>
            <div class="tr">
                <div class="c2 kode">#<?= esc($b['kode_pesanan']) ?></div>
                <div class="c1"><?= esc(\App\Enums\MetodePembayaran::from($b['metode'])->label()) ?> · dana belum masuk</div>
                <div class="c2 b"><?= rupiah($b['jumlah_tagihan']) ?></div>
                <div class="c3 cr">
                    <form method="post" action="<?= site_url('owner/pembayaran/' . (int) $b['id_pembayaran'] . '/konfirmasi') ?>"><?= csrf_field() ?>
                        <button class="btn bo sm" type="submit">Dana sudah masuk</button>
                    </form>
                </div>
            </div>
        <?php endforeach ?>
    </div>
<?php endif ?>

<div class="b" style="margin-top:8px">Riwayat transaksi lunas</div>
<div class="tbl">
    <div class="tr th"><div class="c2">Kode</div><div class="c2">Waktu</div><div class="c2">Metode</div><div class="c2 num">Total</div><div class="c1 cr">Status</div></div>
    <?php if ($riwayat === []): ?><div class="tr mut">Belum ada transaksi.</div><?php endif ?>
    <?php foreach ($riwayat as $r): $sb = \App\Enums\StatusPembayaran::from($r['status']); ?>
        <div class="tr">
            <div class="c2 kode">#<?= esc($r['kode_pesanan']) ?></div>
            <div class="c2"><?= date('H:i', strtotime($r['waktu_lunas'] ?? $r['waktu_dibuat'])) ?></div>
            <div class="c2"><?= esc(\App\Enums\MetodePembayaran::from($r['metode'])->label()) ?></div>
            <div class="c2 num b"><?= rupiah($r['jumlah_tagihan']) ?></div>
            <div class="c1 cr"><span class="badge <?= $sb->kelasBadge() ?>"><?= esc($sb->label()) ?></span></div>
        </div>
    <?php endforeach ?>
</div>
<?= $this->endSection() ?>
