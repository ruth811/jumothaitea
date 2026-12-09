<?php $galat = session('errors') ?? []; ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk - Jumothaitea</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,400;9..144,600;9..144,700&amp;family=Inter:wght@400;500;600;700&amp;display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= base_url('css/jumothaitea.css') ?>">
</head>
<body>
<?php /* S-01: Login */ ?>
<div class="login">
    <section class="login-hero" style="background-image:url('<?= base_url('img/kafe.png') ?>')">
        <div class="login-hero-isi">
            <div class="over" style="color:#E9CDB4">Pesanan · Pembayaran · Stok</div>
            <div class="login-merek">Jumothaitea</div>
            <p class="login-slogan">Pesanan, pembayaran, dan laporan usaha dalam satu tempat yang rapi.</p>
        </div>
        <div class="kaca">
            <div class="over" style="color:#F6C9A0">Contoh ringkasan hari ini</div>
            <div class="kaca-isi">
                <div><div class="big">24</div><span>pesanan</span></div>
                <div><div class="big">Rp1,24 jt</div><span>pemasukan</span></div>
                <div><div class="big">5</div><span>pesanan aktif</span></div>
            </div>
        </div>
        <div class="login-kaki">Home cafe di Medan · Sistem Informasi Manajemen dan Pemesanan</div>
    </section>

    <section class="login-form">
        <form class="kotak" method="post" action="<?= site_url('login') ?>">
            <?= csrf_field() ?>
            <div>
                <div class="mh">Masuk</div>
                <div class="sub">Waiter, barista, dan owner masuk sesuai perannya masing-masing.</div>
            </div>
            <?php if (session('galat')): ?><div class="alert a-bad"><?= esc(session('galat')) ?></div><?php endif ?>

            <div>
                <label class="lbl" for="username">Nama pengguna</label>
                <input id="username" name="username" placeholder="mis. waiter01" class="inp <?= isset($galat['username']) ? 'err' : '' ?>" value="<?= esc(old('username')) ?>" autocomplete="username" autofocus>
                <?php if (isset($galat['username'])): ?><div class="errt"><?= esc($galat['username']) ?></div><?php endif ?>
            </div>
            <div>
                <label class="lbl" for="password">Kata sandi</label>
                <input id="password" name="password" type="password" class="inp <?= isset($galat['password']) ? 'err' : '' ?>" autocomplete="current-password">
                <?php if (isset($galat['password'])): ?><div class="errt"><?= esc($galat['password']) ?></div><?php endif ?>
            </div>

            <button class="btn bp full" type="submit">Masuk</button>
            <div class="mut" style="font-size:12px;text-align:center">Lupa kata sandi? Minta owner untuk mengatur ulang akun Anda.</div>
        </form>
    </section>
</div>
</body>
</html>
