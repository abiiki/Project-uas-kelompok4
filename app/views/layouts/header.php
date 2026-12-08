<?php $flash = take_flash(); ?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'POS') ?> | Toko POS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= e(PUBLIC_ASSET_URL . '/css/app.css') ?>" rel="stylesheet">
</head>
<body>
<?php if (!empty($_SESSION['user'])): ?>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark no-print">
    <div class="container">
        <a class="navbar-brand fw-bold" href="<?= e(url('pos')) ?>">Toko POS</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Buka navigasi">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNav">
            <div class="navbar-nav me-auto">
                <a class="nav-link" href="<?= e(url('pos')) ?>">Kasir</a>
                <?php if (($_SESSION['user']['role'] ?? '') === 'admin'): ?>
                    <a class="nav-link" href="<?= e(url('reports')) ?>">Laporan</a>
                <?php endif; ?>
            </div>
            <span class="navbar-text me-lg-3"><?= e($_SESSION['user']['name'] ?? '') ?> · <?= e(ucfirst($_SESSION['user']['role'] ?? '')) ?></span>
            <form method="post" action="<?= e(url('auth/logout')) ?>">
                <?= csrf_field() ?>
                <button class="btn btn-outline-light btn-sm" type="submit">Keluar</button>
            </form>
        </div>
    </div>
</nav>
<?php endif; ?>
<main class="container py-4">
    <?php if ($flash): ?>
        <div class="alert alert-<?= e($flash['type'] ?? 'info') ?>"><?= e($flash['message'] ?? '') ?></div>
    <?php endif; ?>
