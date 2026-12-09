<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($this->renderSection('judul', true)) ?> - Jumothaitea</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,400;9..144,600;9..144,700&amp;family=Inter:wght@400;500;600;700&amp;display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= base_url('css/jumothaitea.css') ?>">
</head>
<body>
<div class="ponsel">
    <?php if (session('galat')): ?><div class="alert a-bad" style="margin:12px 20px 0"><?= esc(session('galat')) ?></div><?php endif ?>
    <?= $this->renderSection('isi') ?>
</div>
<?= $this->renderSection('skrip') ?>
</body>
</html>
