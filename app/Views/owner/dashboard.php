<?php
$maks = max(1, ...array_values($grafik));
$perluTindakan = $belumDibayar + $tunaiMandiri + $belumDikonfirmasi;
?>
<?= $this->extend('layouts/app') ?>
<?= $this->section('judul') ?>Dashboard<?= $this->endSection() ?>
<?= $this->section('subjudul') ?>Ringkasan penjualan dan keuangan hari ini.<?= $this->endSection() ?>

<?php /* S-05: dashboard owner (FR-15, FR-18) */ ?>
<?= $this->section('isi') ?>
<?php if ($perluTindakan > 0): ?>
    <a class="alert a-acc" style="text-decoration:none;color:inherit" href="<?= site_url('owner/pembayaran') ?>"><?= ikon('dompet') ?>
        <span><b>Perlu tindakan:</b>
        <?= implode(' · ', array_filter([
            $belumDibayar ? $belumDibayar . ' pesanan waiter belum dibayar' : '',
            $tunaiMandiri ? $tunaiMandiri . ' pesanan pelanggan menunggu bayar tunai di kasir' : '',
            $belumDikonfirmasi ? $belumDikonfirmasi . ' pembayaran belum dikonfirmasi' : '',
        ])) ?>. Buka Pembayaran ›</span></a>
<?php endif ?>

<div class="stats">
    <div class="stat utama"><span class="chip c-kaca"><?= ikon('naik') ?></span><span class="over">Pemasukan hari ini</span><span class="big"><?= rupiah($laporan['pemasukan']) ?></span><span style="font-size:12px;color:#F2D9C2"><?= $laporan['jumlah_transaksi'] ?> transaksi lunas</span></div>
    <div class="stat"><span class="chip c-merah"><?= ikon('turun') ?></span><span class="over">Pengeluaran hari ini</span><span class="big"><?= rupiah($laporan['pengeluaran']) ?></span></div>
    <div class="stat"><span class="chip c-hijau"><?= ikon('dompet') ?></span><span class="over">Keuntungan hari ini</span><span class="big" style="<?= $laporan['keuntungan'] < 0 ? 'color:var(--danger)' : '' ?>"><?= ($laporan['keuntungan'] < 0 ? '-' : '') . rupiah(abs($laporan['keuntungan'])) ?></span></div>
    <div class="stat"><span class="chip c-biru"><?= ikon('cangkir') ?></span><span class="over">Pesanan hari ini</span><span class="big"><?= (int) $jumlahPesanan ?></span><span class="mut" style="font-size:12px"><?= (int) $aktif ?> sedang antre/diproses</span></div>
</div>

<div class="kolom-dua" style="grid-template-columns:minmax(0,1.4fr) minmax(0,1fr)">
    <div class="card">
        <div class="row" style="justify-content:space-between"><span class="b">Pemasukan 7 hari terakhir</span><a class="acc" style="font-size:13px" href="<?= site_url('owner/laporan') ?>">Lihat laporan ›</a></div>
        <div class="grafik">
            <?php foreach ($grafik as $tgl => $v): ?>
                <div class="kol" title="<?= rupiah($v) ?>"><span style="font-size:10px"><?= $v > 0 ? round($v / 1000) . 'rb' : '' ?></span><span class="t" style="height:<?= round($v / $maks * 100) ?>%"></span><?= tanggal_singkat($tgl, false) ?></div>
            <?php endforeach ?>
        </div>
    </div>
    <div class="card col gap8">
        <div class="row" style="justify-content:space-between"><span class="b">Stok perlu perhatian</span><a class="acc" style="font-size:13px" href="<?= site_url('owner/stok') ?>">Kelola stok ›</a></div>
        <?php if ($stokPerhatian === []): ?>
            <div class="mut">Semua stok aman.</div>
        <?php endif ?>
        <?php foreach (array_slice($stokPerhatian, 0, 5) as $b): $st = \App\Enums\StatusStok::dari($b['stok'], $b['batas_minimum']); ?>
            <div class="row" style="justify-content:space-between;font-size:13px">
                <span><?= esc($b['nama_bahan']) ?> <span class="mut">· <?= angka($b['stok']) ?> <?= esc($b['satuan']) ?></span></span>
                <span class="badge <?= $st === \App\Enums\StatusStok::Habis ? 'b-bad' : 'b-wait' ?>"><?= ucfirst($st->value) ?></span>
            </div>
        <?php endforeach ?>
    </div>
</div>

<div class="b" style="margin-top:6px">Pesanan terbaru</div>
<?php if ($terbaru === []): ?>
    <div class="card mut">Belum ada pesanan.</div>
<?php else: ?>
    <div class="tbl">
        <div class="tr th"><div class="c2">Kode</div><div class="c1">Jenis</div><div class="c2">Total</div><div class="c2">Pesanan</div><div class="c2">Pembayaran</div></div>
        <?php foreach ($terbaru as $p): $st = \App\Enums\StatusPesanan::from($p['status']); ?>
            <div class="tr">
                <div class="c2 kode">#<?= esc($p['kode_pesanan']) ?></div>
                <div class="c1"><?= esc(ringkasan_jenis($p)) ?><?= $p['sumber'] === 'mandiri' ? ' <span class="mut">· Mandiri</span>' : '' ?></div>
                <div class="c2 b"><?= rupiah($p['total']) ?></div>
                <div class="c2"><span class="badge <?= $st->kelasBadge() ?>"><?= esc($st->label()) ?></span></div>
                <div class="c2">
                    <?php if ($p['status'] === 'dibatalkan'): ?>
                        <span class="mut">—</span>
                    <?php elseif ($p['pembayaran']): $sb = \App\Enums\StatusPembayaran::from($p['pembayaran']['status']); ?>
                        <span class="badge <?= $sb->kelasBadge() ?>"><?= esc($sb->label()) ?></span>
                    <?php else: ?>
                        <span class="badge b-neu">Belum dibayar</span>
                    <?php endif ?>
                </div>
            </div>
        <?php endforeach ?>
    </div>
<?php endif ?>
<?= $this->endSection() ?>
