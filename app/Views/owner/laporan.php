<?php
$labelMetode = ['tunai' => 'Tunai', 'transfer' => 'Transfer', 'QRIS' => 'QRIS', 'platform' => 'Platform'];
$maksMetode = max(1, ...array_map(static fn ($m) => (float) $m['total'], $data['metode'] ?: [['total' => 1]]));
?>
<?= $this->extend('layouts/app') ?>
<?= $this->section('judul') ?>Laporan<?= $this->endSection() ?>
<?= $this->section('subjudul') ?>Penjualan, pemasukan, pengeluaran, dan keuntungan per periode.<?= $this->endSection() ?>

<?php /* S-16: laporan harian/bulanan (FR-17, FR-18, UC19) */ ?>
<?= $this->section('isi') ?>
<form method="get" action="<?= site_url('owner/laporan') ?>" class="row gap12" style="flex-wrap:wrap;align-items:flex-end" id="form-periode">
    <div class="seg" style="width:220px">
        <label><input type="radio" name="jenis" value="harian" <?= $jenis === 'harian' ? 'checked' : '' ?> onchange="this.form.periode.value='';this.form.submit()"><span>Harian</span></label>
        <label><input type="radio" name="jenis" value="bulanan" <?= $jenis === 'bulanan' ? 'checked' : '' ?> onchange="this.form.periode.value='';this.form.submit()"><span>Bulanan</span></label>
    </div>
    <div>
        <label class="lbl" for="periode"><?= $jenis === 'harian' ? 'Tanggal' : 'Bulan' ?></label>
        <input id="periode" name="periode" class="inp" style="width:180px" type="<?= $jenis === 'harian' ? 'date' : 'month' ?>" value="<?= esc($nilai) ?>" max="<?= $jenis === 'harian' ? date('Y-m-d') : date('Y-m') ?>">
    </div>
    <button class="btn bo" type="submit">Tampilkan</button>
    <div class="grow"></div>
    <a class="btn bp" href="<?= site_url('owner/laporan/unduh?' . http_build_query(['jenis' => $jenis, 'periode' => $nilai])) ?>">Unduh laporan (CSV)</a>
</form>

<div class="b">Periode: <?= esc($judulPeriode) ?></div>
<div class="stats">
    <div class="stat utama"><span class="chip c-kaca"><?= ikon('naik') ?></span><span class="over">Pemasukan</span><span class="big"><?= rupiah($data['pemasukan']) ?></span><span style="font-size:12px;color:#F2D9C2"><?= $data['jumlah_transaksi'] ?> transaksi lunas</span></div>
    <div class="stat"><span class="chip c-merah"><?= ikon('turun') ?></span><span class="over">Pengeluaran</span><span class="big"><?= rupiah($data['pengeluaran']) ?></span><span class="mut" style="font-size:12px"><?= $data['jumlah_pengeluaran'] ?> catatan</span></div>
    <div class="stat"><span class="chip c-hijau"><?= ikon('dompet') ?></span><span class="over">Keuntungan</span><span class="big" style="<?= $data['keuntungan'] < 0 ? 'color:var(--danger)' : '' ?>"><?= ($data['keuntungan'] < 0 ? '-' : '') . rupiah(abs($data['keuntungan'])) ?></span><span class="mut" style="font-size:12px">Pemasukan dikurangi pengeluaran</span></div>
</div>

<?php if ($jenis === 'bulanan'): $maksHari = max(1, ...array_values(array_column($data['per_hari'], 'masuk'))); ?>
    <div class="card">
        <div class="b">Pemasukan per hari</div>
        <div class="grafik" style="gap:3px">
            <?php foreach ($data['per_hari'] as $tgl => $v): ?>
                <div class="kol" title="<?= tanggal_singkat($tgl, false) ?>: <?= rupiah($v['masuk']) ?>"><span class="t" style="height:<?= round($v['masuk'] / $maksHari * 100) ?>%"></span><?= (int) date('j', strtotime($tgl)) % 5 === 1 ? date('j', strtotime($tgl)) : '&nbsp;' ?></div>
            <?php endforeach ?>
        </div>
    </div>
<?php endif ?>

<div class="kolom-dua">
    <div class="col gap8">
        <div class="b">Menu terlaris</div>
        <div class="tbl">
            <div class="tr th"><div class="c1">Menu</div><div class="c2 num">Terjual</div><div class="c2 num">Pemasukan</div></div>
            <?php if ($data['menu_terlaris'] === []): ?><div class="tr mut">Belum ada penjualan lunas pada periode ini.</div><?php endif ?>
            <?php foreach ($data['menu_terlaris'] as $i => $m): ?>
                <div class="tr"><div class="c1"><span class="mut"><?= $i + 1 ?>.</span> <b><?= esc($m['nama_menu']) ?></b></div><div class="c2 num"><?= (int) $m['terjual'] ?></div><div class="c2 num b"><?= rupiah($m['pemasukan']) ?></div></div>
            <?php endforeach ?>
        </div>
    </div>
    <div class="col gap8">
        <div class="b">Metode pembayaran</div>
        <div class="card col gap12">
            <?php if ($data['metode'] === []): ?><div class="mut">Belum ada transaksi.</div><?php endif ?>
            <?php foreach ($data['metode'] as $m): ?>
                <div>
                    <div class="row" style="justify-content:space-between;font-size:13px"><span><?= esc($labelMetode[$m['metode']] ?? $m['metode']) ?> · <?= (int) $m['n'] ?> transaksi</span><b><?= rupiah($m['total']) ?></b></div>
                    <div class="batang"><span style="width:<?= round((float) $m['total'] / $maksMetode * 100) ?>%"></span></div>
                </div>
            <?php endforeach ?>
        </div>
    </div>
</div>
<div class="note">Penjualan dan pemasukan dihitung dari pembayaran berstatus lunas menurut waktu lunasnya. Pesanan dibatalkan dan pembayaran belum dikonfirmasi tidak dihitung.</div>
<?= $this->endSection() ?>
