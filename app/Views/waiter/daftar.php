<?= $this->extend('layouts/app') ?>
<?= $this->section('judul') ?>Daftar Pesanan<?= $this->endSection() ?>
<?= $this->section('subjudul') ?>Pesanan hari ini. Pesanan waiter bisa diubah atau dibatalkan selama masih menunggu.<?= $this->endSection() ?>

<?php /* S-03: Waiter daftar pesanan (FR-07: pembatalan; ubah item dikerjakan Minggu 4) */ ?>
<?= $this->section('isi') ?>
<?php if ($pesanan === []): ?>
    <div class="card mut">Belum ada pesanan hari ini.</div>
<?php else: ?>
    <div class="tbl">
        <div class="tr th"><div class="c2">Kode</div><div class="c1">Pesanan</div><div class="c2">Total</div><div class="c2">Status</div><div class="c3 cr">Aksi</div></div>
        <?php foreach ($pesanan as $p): $st = \App\Enums\StatusPesanan::from($p['status']); ?>
            <div class="tr">
                <div class="c2 kode">#<?= esc($p['kode_pesanan']) ?></div>
                <div class="c1">
                    <div><?= esc(ringkasan_jenis($p)) ?><?= $p['sumber'] === 'mandiri' ? ' · <span class="mut">Mandiri</span>' : '' ?></div>
                    <div class="mut"><?= esc(implode(', ', array_map(static fn ($d) => $d['nama_menu'] . ' ×' . $d['jumlah'], $p['detail']))) ?></div>
                </div>
                <div class="c2 b"><?= rupiah($p['total']) ?></div>
                <div class="c2"><span class="badge <?= $st->kelasBadge() ?>"><?= esc($st->label()) ?></span></div>
                <div class="c3 cr">
                    <?php if ($p['status'] === $menunggu && $p['sumber'] === 'waiter'): ?>
                        <div class="row gap8" style="justify-content:flex-end">
                            <a class="btn bo sm" href="<?= site_url('waiter/pesanan/' . (int) $p['id_pesanan'] . '/ubah') ?>">Ubah</a>
                            <form method="post" action="<?= site_url('waiter/pesanan/' . (int) $p['id_pesanan'] . '/batal') ?>" onsubmit="return confirm('Batalkan pesanan <?= esc($p['kode_pesanan'], 'js') ?>?')"><?= csrf_field() ?>
                                <button class="btn bd sm" type="submit">Batalkan</button>
                            </form>
                        </div>
                    <?php endif ?>
                </div>
            </div>
        <?php endforeach ?>
    </div>
<?php endif ?>
<?= $this->endSection() ?>
