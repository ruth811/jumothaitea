<?php
$labelMetode = ['tunai' => 'Tunai', 'transfer' => 'Transfer', 'QRIS' => 'QRIS', 'platform' => 'Platform'];
$labelJenis = ['dine-in' => 'Dine-in', 'takeaway' => 'Takeaway', 'delivery' => 'Delivery'];
$labelKeluar = ['bahan baku' => 'Bahan baku', 'operasional' => 'Operasional', 'lainnya' => 'Lainnya'];
$maks = static fn (array $daftar, string $kolom): float => max(1.0, ...array_map(static fn ($r) => (float) $r[$kolom], $daftar ?: [[$kolom => 1]]));
$persen = static fn (float $nilai, float $total): string => $total > 0 ? number_format($nilai / $total * 100, 1, ',', '.') . '%' : '0%';
$pemasukan = (float) $data['pemasukan'];
$adaPenjualan = $data['jumlah_transaksi'] > 0;

// Parameter query yang dibawa saat berpindah halaman / mengganti saringan.
$dasarQuery = ['jenis' => $jenis, 'periode' => $nilai];
$querySaring = array_filter(['f_jenis' => $saring['jenis'], 'f_metode' => $saring['metode'], 'cari' => $saring['cari'], 'per' => $perHalaman === 20 ? null : $perHalaman], static fn ($v) => $v !== null && $v !== '');
$urlHal = static fn (int $h): string => site_url('owner/laporan') . '?' . http_build_query($dasarQuery + $querySaring + ['hal' => $h]) . '#transaksi';

// Grafik: bulanan per tanggal, harian per jam (hanya jam yang ada penjualan, minimal 08.00–22.00).
if ($jenis === 'bulanan') {
    $maksHari = max(1, ...array_values(array_column($data['per_hari'], 'masuk')));
    $hariTerbaik = $adaPenjualan ? array_search(max(array_column($data['per_hari'], 'masuk')), array_combine(array_keys($data['per_hari']), array_column($data['per_hari'], 'masuk')), true) : null;
    $hariAktif = count(array_filter($data['per_hari'], static fn ($v) => $v['n'] > 0));
} else {
    $jamAda = array_keys(array_filter($data['per_jam'], static fn ($v) => $v['n'] > 0));
    $jamAwal = min([8, ...$jamAda]);
    $jamAkhir = max([22, ...$jamAda]);
    $maksJam = max(1, ...array_column($data['per_jam'], 'masuk'));
    $jamRamai = $adaPenjualan ? array_search(max(array_column($data['per_jam'], 'n')), array_column($data['per_jam'], 'n'), true) : null;
}
?>
<?= $this->extend('layouts/app') ?>
<?= $this->section('judul') ?>Laporan<?= $this->endSection() ?>

<?= $this->section('skrip') ?>
<script>
// Saat dicetak, buka daftar menu yang tersembunyi agar ikut tercetak.
window.addEventListener('beforeprint', function () { document.querySelectorAll('details.lap-lebih').forEach(function (d) { d.open = true; }); });
</script>
<?= $this->endSection() ?>
<?= $this->section('subjudul') ?>Penjualan, pemasukan, pengeluaran, dan keuntungan per periode.<?= $this->endSection() ?>

<?= $this->section('skrip') ?>
<script>
// Saat dicetak, buka daftar menu yang tersembunyi agar ikut tercetak.
window.addEventListener('beforeprint', function () { document.querySelectorAll('details.lap-lebih').forEach(function (d) { d.open = true; }); });
</script>
<?= $this->endSection() ?>

<?php /* S-16: laporan harian/bulanan (FR-17, FR-18, UC19) */ ?>
<?= $this->section('isi') ?>
<style>
.lap-kpi{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:12px}
.lap-kpi>div{background:#fff;border:1px solid var(--line);border-radius:14px;padding:14px 16px;display:flex;flex-direction:column;gap:4px}
.lap-kpi .nilai{font-family:'Fraunces',Georgia,serif;font-size:21px;font-weight:600}
.lap-judul{display:flex;align-items:baseline;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:12px}
.lap-judul .b{font-size:15px}
.lap-grafik{display:flex;align-items:flex-end;gap:3px;height:170px;border-bottom:1px solid var(--line);padding-top:18px}
.lap-grafik .kol{flex:1;display:flex;flex-direction:column;justify-content:flex-end;align-items:center;height:100%;position:relative;min-width:0}
.lap-grafik .kol .t{width:100%;max-width:34px;border-radius:6px 6px 2px 2px;background:var(--grad-aksen, var(--accent));min-height:2px}
.lap-grafik .kol .t.nol{background:var(--subtle)}
.lap-grafik .kol .t.puncak{background:var(--espresso)}
.lap-grafik .kol .v{position:absolute;top:-16px;font-size:10px;color:var(--ink2);white-space:nowrap}
.lap-sumbu{display:flex;gap:3px;font-size:10.5px;color:var(--ink3);margin-top:6px}
.lap-sumbu span{flex:1;text-align:center;min-width:0}
.lap-bar{display:grid;grid-template-columns:minmax(110px,1.1fr) 2fr auto;gap:10px;align-items:center;font-size:13px;padding:7px 0;border-top:1px solid var(--line)}
.lap-bar:first-of-type{border-top:0}
.lap-bar .batang{height:9px}
.lap-bar .ang{text-align:right;white-space:nowrap}
.lap-tabel{width:100%;border-collapse:collapse;font-size:13px}
.lap-tabel th{background:var(--subtle);font-size:10.5px;letter-spacing:.1em;text-transform:uppercase;color:var(--ink3);font-weight:500;text-align:left;padding:10px 12px;position:sticky;top:0}
.lap-tabel td{padding:10px 12px;border-top:1px solid var(--line);vertical-align:top}
.lap-tabel tr:nth-child(even) td{background:#FCFAF6}
.lap-tabel .num{text-align:right;white-space:nowrap}
.lap-tabel tfoot td{background:var(--subtle)!important;font-weight:600}
.lap-tabel .rinci{color:var(--ink2);font-size:12px;max-width:340px}
.lap-gulir{overflow:auto;border:1px solid var(--line);border-radius:14px;background:#fff}
.lap-share{display:flex;align-items:center;gap:8px}
.lap-share .batang{flex:1;height:7px;min-width:60px}
.lap-pager{display:flex;gap:6px;flex-wrap:wrap;align-items:center}
.lap-pager a,.lap-pager span.ini{min-width:34px;height:34px;padding:0 10px;border-radius:9px;border:1px solid var(--linestrong);display:inline-flex;align-items:center;justify-content:center;font-size:12px;background:#fff}
.lap-pager span.ini{background:var(--accent);border-color:var(--accent);color:#fff;font-weight:600}
.lap-pager .mati{opacity:.4;pointer-events:none}
.lap-saring{display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end}
.lap-saring .inp{min-height:38px;padding:8px 12px;width:auto}
.lap-cetak-judul{display:none}
details.lap-lebih summary{cursor:pointer;color:var(--accent);font-size:13px;font-weight:600;padding:10px 12px;list-style:none}
@media print{
  .side,.top,#form-periode,.lap-saring,.lap-pager,.no-print,.alert{display:none!important}
  .main{padding:0!important;gap:12px!important}
  body{background:#fff;font-size:11px}
  .card,.lap-kpi>div,.stat,.lap-gulir{break-inside:avoid;border-color:#ccc}
  .lap-gulir{overflow:visible;border:0}
  .lap-tabel th{position:static}
  .lap-cetak-judul{display:block}
  .lap-judul{break-after:avoid}
  details.lap-lebih>*{display:block}
  details.lap-lebih summary{display:none}
  .stat.utama{background:#fff!important;color:#000!important}
  .stat.utama *{color:#000!important}
}
</style>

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
    <button class="btn bo" type="button" onclick="window.print()">Cetak / simpan PDF</button>
    <a class="btn bo" href="<?= site_url('owner/laporan/unduh?' . http_build_query(['jenis' => $jenis, 'periode' => $nilai])) ?>" title="Data mentah untuk aplikasi lain">CSV</a>
    <a class="btn bp" href="<?= site_url('owner/laporan/unduh-excel?' . http_build_query(['jenis' => $jenis, 'periode' => $nilai])) ?>">Unduh laporan Excel</a>
</form>

<div class="lap-cetak-judul"><div class="h1" style="font-size:22px">Laporan Jumothaitea</div><div class="mut">Dicetak <?= tanggal_singkat(time()) ?> <?= date('H.i') ?></div></div>
<div class="b">Periode: <?= esc($judulPeriode) ?></div>

<div class="stats">
    <div class="stat utama"><span class="chip c-kaca"><?= ikon('naik') ?></span><span class="over">Pemasukan</span><span class="big"><?= rupiah($data['pemasukan']) ?></span><span style="font-size:12px;color:#F2D9C2"><?= $data['jumlah_transaksi'] ?> transaksi lunas</span></div>
    <div class="stat"><span class="chip c-merah"><?= ikon('turun') ?></span><span class="over">Pengeluaran</span><span class="big"><?= rupiah($data['pengeluaran']) ?></span><span class="mut" style="font-size:12px"><?= $data['jumlah_pengeluaran'] ?> catatan</span></div>
    <div class="stat"><span class="chip c-hijau"><?= ikon('dompet') ?></span><span class="over">Keuntungan</span><span class="big" style="<?= $data['keuntungan'] < 0 ? 'color:var(--danger)' : '' ?>"><?= ($data['keuntungan'] < 0 ? '-' : '') . rupiah(abs($data['keuntungan'])) ?></span><span class="mut" style="font-size:12px">Pemasukan dikurangi pengeluaran</span></div>
</div>

<div class="lap-kpi">
    <div><span class="over">Transaksi lunas</span><span class="nilai"><?= number_format($data['jumlah_transaksi'], 0, ',', '.') ?></span><span class="mut" style="font-size:12px">pesanan dibayar</span></div>
    <div><span class="over">Rata-rata / transaksi</span><span class="nilai"><?= rupiah($data['rata_rata']) ?></span><span class="mut" style="font-size:12px">nilai pesanan rata-rata</span></div>
    <div><span class="over">Item terjual</span><span class="nilai"><?= number_format($data['item_terjual'], 0, ',', '.') ?></span><span class="mut" style="font-size:12px">porsi dari <?= count($data['menu_terlaris']) ?> menu</span></div>
    <?php if ($jenis === 'bulanan'): ?>
        <div><span class="over">Hari terlaris</span><span class="nilai"><?= $hariTerbaik ? tanggal_singkat($hariTerbaik, false) : '-' ?></span><span class="mut" style="font-size:12px"><?= $hariTerbaik ? rupiah($data['per_hari'][$hariTerbaik]['masuk']) . ' · ' . $hariAktif . ' hari berjualan' : 'belum ada penjualan' ?></span></div>
    <?php else: ?>
        <div><span class="over">Jam teramai</span><span class="nilai"><?= $jamRamai !== null ? sprintf('%02d.00', $jamRamai) : '-' ?></span><span class="mut" style="font-size:12px"><?= $jamRamai !== null ? $data['per_jam'][$jamRamai]['n'] . ' transaksi pada jam itu' : 'belum ada penjualan' ?></span></div>
    <?php endif ?>
    <div><span class="over">Pesanan dibatalkan</span><span class="nilai" style="<?= $data['pesanan_batal'] > 0 ? 'color:var(--danger)' : '' ?>"><?= $data['pesanan_batal'] ?></span><span class="mut" style="font-size:12px">tidak dihitung pemasukan</span></div>
</div>

<?php if ($jenis === 'bulanan'): ?>
    <div class="card">
        <div class="lap-judul"><span class="b">Pemasukan per hari</span><span class="mut" style="font-size:12px">Batang gelap = hari dengan pemasukan tertinggi. Arahkan kursor ke batang untuk melihat angkanya.</span></div>
        <div class="lap-grafik grafik">
            <?php foreach ($data['per_hari'] as $tgl => $v): ?>
                <div class="kol" title="<?= tanggal_singkat($tgl, false) ?>: <?= rupiah($v['masuk']) ?> · <?= $v['n'] ?> transaksi"><span class="t <?= $v['masuk'] <= 0 ? 'nol' : ($tgl === $hariTerbaik ? 'puncak' : '') ?>" style="height:<?= max(1, round($v['masuk'] / $maksHari * 100)) ?>%"></span></div>
            <?php endforeach ?>
        </div>
        <div class="lap-sumbu"><?php foreach ($data['per_hari'] as $tgl => $v): $h = (int) date('j', strtotime($tgl)); ?><span><?= $h === 1 || $h % 5 === 0 ? $h : '' ?></span><?php endforeach ?></div>
    </div>
<?php else: ?>
    <div class="card">
        <div class="lap-judul"><span class="b">Pemasukan per jam</span><span class="mut" style="font-size:12px">Menurut jam pembayaran lunas. Batang gelap = jam teramai.</span></div>
        <div class="lap-grafik grafik">
            <?php for ($j = $jamAwal; $j <= $jamAkhir; $j++): $v = $data['per_jam'][$j]; ?>
                <div class="kol" title="<?= sprintf('%02d.00–%02d.59', $j, $j) ?>: <?= rupiah($v['masuk']) ?> · <?= $v['n'] ?> transaksi"><?php if ($v['n'] > 0): ?><span class="v"><?= $v['n'] ?></span><?php endif ?><span class="t <?= $v['n'] === 0 ? 'nol' : ($j === $jamRamai ? 'puncak' : '') ?>" style="height:<?= max(1, round($v['masuk'] / $maksJam * 100)) ?>%"></span></div>
            <?php endfor ?>
        </div>
        <div class="lap-sumbu"><?php for ($j = $jamAwal; $j <= $jamAkhir; $j++): ?><span><?= sprintf('%02d', $j) ?></span><?php endfor ?></div>
        <div class="mut" style="font-size:11px;margin-top:6px">Angka di atas batang = jumlah transaksi.</div>
    </div>
<?php endif ?>

<div class="kolom-dua" style="grid-template-columns:1fr 1fr">
    <div class="card">
        <div class="lap-judul"><span class="b">Jenis pesanan</span><span class="mut" style="font-size:12px">transaksi · total</span></div>
        <?php if ($data['jenis'] === []): ?><div class="mut">Belum ada transaksi.</div><?php endif ?>
        <?php $m = $maks($data['jenis'], 'total'); foreach ($data['jenis'] as $r): ?>
            <div class="lap-bar"><span><b><?= esc($labelJenis[$r['jenis_pesanan']] ?? $r['jenis_pesanan']) ?></b> <span class="mut">· <?= (int) $r['n'] ?></span></span><div class="batang"><span style="width:<?= round((float) $r['total'] / $m * 100) ?>%"></span></div><span class="ang"><b><?= rupiah($r['total']) ?></b> <span class="mut"><?= $persen((float) $r['total'], $pemasukan) ?></span></span></div>
        <?php endforeach ?>
    </div>
    <div class="card">
        <div class="lap-judul"><span class="b">Metode pembayaran</span><span class="mut" style="font-size:12px">transaksi · total</span></div>
        <?php if ($data['metode'] === []): ?><div class="mut">Belum ada transaksi.</div><?php endif ?>
        <?php $m = $maks($data['metode'], 'total'); foreach ($data['metode'] as $r): ?>
            <div class="lap-bar"><span><b><?= esc($labelMetode[$r['metode']] ?? $r['metode']) ?></b> <span class="mut">· <?= (int) $r['n'] ?></span></span><div class="batang"><span style="width:<?= round((float) $r['total'] / $m * 100) ?>%"></span></div><span class="ang"><b><?= rupiah($r['total']) ?></b> <span class="mut"><?= $persen((float) $r['total'], $pemasukan) ?></span></span></div>
        <?php endforeach ?>
    </div>
    <div class="card">
        <div class="lap-judul"><span class="b">Penjualan per kategori</span><span class="mut" style="font-size:12px">porsi · total</span></div>
        <?php if ($data['kategori'] === []): ?><div class="mut">Belum ada penjualan.</div><?php endif ?>
        <?php $m = $maks($data['kategori'], 'pemasukan'); foreach ($data['kategori'] as $r): ?>
            <div class="lap-bar"><span><b><?= esc($r['nama_kategori']) ?></b> <span class="mut">· <?= (int) $r['terjual'] ?></span></span><div class="batang"><span style="width:<?= round((float) $r['pemasukan'] / $m * 100) ?>%"></span></div><span class="ang"><b><?= rupiah($r['pemasukan']) ?></b> <span class="mut"><?= $persen((float) $r['pemasukan'], $pemasukan) ?></span></span></div>
        <?php endforeach ?>
    </div>
    <div class="card">
        <div class="lap-judul"><span class="b">Pengeluaran per kategori</span><span class="mut" style="font-size:12px">catatan · total</span></div>
        <?php if ($data['pengeluaran_kategori'] === []): ?><div class="mut">Tidak ada pengeluaran pada periode ini.</div><?php endif ?>
        <?php $m = $maks($data['pengeluaran_kategori'], 'total'); foreach ($data['pengeluaran_kategori'] as $r): ?>
            <div class="lap-bar"><span><b><?= esc($labelKeluar[$r['kategori']] ?? $r['kategori']) ?></b> <span class="mut">· <?= (int) $r['n'] ?></span></span><div class="batang"><span style="width:<?= round((float) $r['total'] / $m * 100) ?>%;background:var(--danger)"></span></div><span class="ang"><b><?= rupiah($r['total']) ?></b></span></div>
        <?php endforeach ?>
    </div>
</div>

<div class="col gap8">
    <div class="lap-judul" style="margin:0"><span class="b">Menu terlaris</span><span class="mut" style="font-size:12px">Diurutkan dari porsi terbanyak · porsi = bagian dari total pemasukan</span></div>
    <div class="lap-gulir">
        <table class="lap-tabel">
            <thead><tr><th style="width:44px">#</th><th>Menu</th><th>Kategori</th><th class="num">Terjual</th><th class="num">Pemasukan</th><th style="width:200px">Porsi pemasukan</th></tr></thead>
            <?php if ($data['menu_terlaris'] === []): ?>
                <tbody><tr><td colspan="6" class="mut">Belum ada penjualan lunas pada periode ini.</td></tr></tbody>
            <?php else: ?>
                <?php $mMenu = $maks($data['menu_terlaris'], 'pemasukan'); $isiBaris = static function (array $r, int $i) use ($mMenu, $persen, $pemasukan): string {
                    return '<tr><td class="mut">' . ($i + 1) . '</td><td><b>' . esc($r['nama_menu']) . '</b></td><td class="mut">' . esc($r['nama_kategori']) . '</td><td class="num">' . (int) $r['terjual'] . '</td><td class="num b">' . rupiah($r['pemasukan']) . '</td>'
                        . '<td><div class="lap-share"><div class="batang"><span style="width:' . round((float) $r['pemasukan'] / $mMenu * 100) . '%"></span></div><span class="mut" style="font-size:12px;width:44px;text-align:right">' . $persen((float) $r['pemasukan'], $pemasukan) . '</span></div></td></tr>';
                }; ?>
                <tbody><?php foreach (array_slice($data['menu_terlaris'], 0, 10) as $i => $r) { echo $isiBaris($r, $i); } ?></tbody>
                <tfoot><tr><td></td><td>Total</td><td></td><td class="num"><?= number_format($data['item_terjual'], 0, ',', '.') ?></td><td class="num"><?= rupiah(array_sum(array_map(static fn ($r) => (float) $r['pemasukan'], $data['menu_terlaris']))) ?></td><td></td></tr></tfoot>
            <?php endif ?>
        </table>
        <?php if (count($data['menu_terlaris']) > 10): ?>
            <details class="lap-lebih"><summary>Tampilkan <?= count($data['menu_terlaris']) - 10 ?> menu lainnya</summary>
                <table class="lap-tabel"><tbody><?php foreach (array_slice($data['menu_terlaris'], 10, null, true) as $i => $r) { echo $isiBaris($r, $i); } ?></tbody></table>
            </details>
        <?php endif ?>
    </div>
</div>

<div class="kolom-dua" style="grid-template-columns:1fr 1fr">
    <?php foreach (['bahan' => ['Pemakaian bahan resep', 'Semua jenis pesanan'], 'kemasan' => ['Pemakaian kemasan bawa pulang', 'Hanya takeaway dan delivery']] as $k => [$judulP, $ketP]): ?>
        <div class="col gap8">
            <div class="lap-judul" style="margin:0"><span class="b"><?= $judulP ?></span><span class="mut" style="font-size:12px"><?= $ketP ?></span></div>
            <div class="lap-gulir" style="max-height:360px">
                <table class="lap-tabel">
                    <thead><tr><th><?= $k === 'bahan' ? 'Bahan' : 'Kemasan' ?></th><th class="num">Terpakai</th><th class="num">Stok sekarang</th></tr></thead>
                    <tbody>
                    <?php if ($data['pemakaian'][$k] === []): ?><tr><td colspan="3" class="mut">Tidak ada pemakaian pada periode ini.</td></tr><?php endif ?>
                    <?php foreach ($data['pemakaian'][$k] as $r): $tipis = (float) $r['stok'] <= (float) $r['batas_minimum']; ?>
                        <tr><td><?= esc($r['nama_bahan']) ?></td><td class="num b"><?= angka($r['terpakai']) ?> <span class="mut" style="font-weight:400"><?= esc($r['satuan']) ?></span></td><td class="num"><?php if ($tipis): ?><span class="badge b-bad"><?= angka($r['stok']) ?> · menipis</span><?php else: ?><?= angka($r['stok']) ?><?php endif ?></td></tr>
                    <?php endforeach ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endforeach ?>
</div>

<div class="col gap12" id="transaksi">
    <div class="lap-judul" style="margin:0">
        <span class="b">Daftar transaksi</span>
        <span class="mut" style="font-size:12px"><?php if ($trx['total'] > 0): $dari = ($trx['halaman'] - 1) * $trx['per_halaman'] + 1; ?>Menampilkan <?= $dari ?>–<?= min($trx['total'], $dari + count($trx['baris']) - 1) ?> dari <?= $trx['total'] ?> transaksi · total <?= rupiah($trx['jumlah']) ?><?php else: ?>Tidak ada transaksi<?php endif ?></span>
    </div>
    <form method="get" action="<?= site_url('owner/laporan') ?>#transaksi" class="lap-saring">
        <input type="hidden" name="jenis" value="<?= esc($jenis, 'attr') ?>"><input type="hidden" name="periode" value="<?= esc($nilai, 'attr') ?>">
        <div><label class="lbl" for="cari">Cari kode</label><input id="cari" name="cari" class="inp" style="width:150px" placeholder="mis. A017" value="<?= esc($saring['cari'], 'attr') ?>" maxlength="12"></div>
        <div><label class="lbl" for="f_jenis">Jenis</label><select id="f_jenis" name="f_jenis" class="inp"><option value="">Semua jenis</option><?php foreach ($labelJenis as $v => $l): ?><option value="<?= $v ?>" <?= $saring['jenis'] === $v ? 'selected' : '' ?>><?= $l ?></option><?php endforeach ?></select></div>
        <div><label class="lbl" for="f_metode">Metode</label><select id="f_metode" name="f_metode" class="inp"><option value="">Semua metode</option><?php foreach ($labelMetode as $v => $l): ?><option value="<?= $v ?>" <?= $saring['metode'] === $v ? 'selected' : '' ?>><?= $l ?></option><?php endforeach ?></select></div>
        <div><label class="lbl" for="per">Baris</label><select id="per" name="per" class="inp"><?php foreach ([20 => '20 per halaman', 50 => '50 per halaman', 100 => '100 per halaman', 0 => 'Semua (untuk cetak)'] as $v => $l): ?><option value="<?= $v ?>" <?= $perHalaman === $v ? 'selected' : '' ?>><?= $l ?></option><?php endforeach ?></select></div>
        <button class="btn bo" type="submit">Terapkan</button>
        <?php if ($querySaring !== []): ?><a class="btn bo" href="<?= site_url('owner/laporan?' . http_build_query($dasarQuery)) ?>#transaksi">Reset</a><?php endif ?>
    </form>
    <div class="lap-gulir">
        <table class="lap-tabel">
            <thead><tr><th style="width:44px">No</th><th><?= $jenis === 'bulanan' ? 'Waktu lunas' : 'Jam' ?></th><th>Kode</th><th>Jenis</th><th>Pesanan</th><th>Metode</th><th class="num">Total</th></tr></thead>
            <tbody>
            <?php if ($trx['baris'] === []): ?><tr><td colspan="7" class="mut">Tidak ada transaksi lunas yang cocok.</td></tr><?php endif ?>
            <?php foreach ($trx['baris'] as $i => $t): $w = strtotime($t['waktu_lunas']); ?>
                <tr>
                    <td class="mut"><?= ($trx['halaman'] - 1) * $trx['per_halaman'] + $i + 1 ?></td>
                    <td style="white-space:nowrap"><?= $jenis === 'bulanan' ? tanggal_singkat($w, false) . ', ' : '' ?><?= date('H.i', $w) ?></td>
                    <td class="kode" style="white-space:nowrap"><?= esc($t['kode_pesanan']) ?></td>
                    <td style="white-space:nowrap"><span class="badge <?= $t['jenis_pesanan'] === 'dine-in' ? 'b-neu' : ($t['jenis_pesanan'] === 'takeaway' ? 'b-proc' : 'b-wait') ?>"><?= esc($labelJenis[$t['jenis_pesanan']] ?? $t['jenis_pesanan']) ?></span><?= $t['jenis_pesanan'] === 'dine-in' && $t['nomor_meja'] ? ' <span class="mut" style="font-size:12px">meja ' . esc($t['nomor_meja']) . '</span>' : '' ?><?= $t['platform'] ? ' <span class="mut" style="font-size:12px">' . esc($t['platform']) . '</span>' : '' ?></td>
                    <td class="rinci"><?= esc($t['rincian']) ?> <span class="mut">(<?= (int) $t['jumlah_item'] ?> item)</span></td>
                    <td><?= esc($labelMetode[$t['metode']] ?? $t['metode']) ?></td>
                    <td class="num b"><?= rupiah($t['jumlah_tagihan']) ?></td>
                </tr>
            <?php endforeach ?>
            </tbody>
            <?php if ($trx['baris'] !== []): ?><tfoot><tr><td colspan="6">Total <?= $trx['total'] ?> transaksi<?= $querySaring !== [] && array_diff_key($querySaring, ['per' => 1]) !== [] ? ' (sesuai saringan)' : '' ?></td><td class="num"><?= rupiah($trx['jumlah']) ?></td></tr></tfoot><?php endif ?>
        </table>
    </div>
    <?php if ($trx['jumlah_halaman'] > 1): $h = $trx['halaman']; $n = $trx['jumlah_halaman']; ?>
        <nav class="lap-pager" aria-label="Halaman transaksi">
            <a class="<?= $h <= 1 ? 'mati' : '' ?>" href="<?= $urlHal($h - 1) ?>">‹ Sebelumnya</a>
            <?php $tampil = array_unique(array_filter([1, $h - 2, $h - 1, $h, $h + 1, $h + 2, $n], static fn ($x) => $x >= 1 && $x <= $n)); sort($tampil); $sebelum = 0;
            foreach ($tampil as $x): if ($x - $sebelum > 1): ?><span class="mut">…</span><?php endif; $sebelum = $x; ?>
                <?php if ($x === $h): ?><span class="ini" aria-current="page"><?= $x ?></span><?php else: ?><a href="<?= $urlHal($x) ?>"><?= $x ?></a><?php endif ?>
            <?php endforeach ?>
            <a class="<?= $h >= $n ? 'mati' : '' ?>" href="<?= $urlHal($h + 1) ?>">Berikutnya ›</a>
        </nav>
    <?php endif ?>
</div>

<div class="note">Penjualan dan pemasukan dihitung dari pembayaran berstatus lunas menurut waktu lunasnya. Pesanan dibatalkan dan pembayaran belum dikonfirmasi tidak dihitung. Pemakaian bahan dan kemasan diambil dari riwayat stok karena pesanan (sudah dikurangi stok yang dikembalikan saat pesanan dibatalkan). Untuk mencetak seluruh transaksi, pilih "Semua (untuk cetak)" pada kolom Baris lalu tekan Cetak / simpan PDF.</div>
<?= $this->endSection() ?>

<?= $this->section('skrip') ?>
<script>
// Saat dicetak, buka daftar menu yang tersembunyi agar ikut tercetak.
window.addEventListener('beforeprint', function () { document.querySelectorAll('details.lap-lebih').forEach(function (d) { d.open = true; }); });
</script>
<?= $this->endSection() ?>
