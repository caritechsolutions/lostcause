<?php /** @var string $content */ $user = current_user(); $nav = $nav ?? ''; ?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($museum['name'] ?? 'Museum') ?> · Admin</title>
    <link rel="icon" href="/favicon.ico" sizes="48x48">
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
    <link rel="stylesheet" href="/assets/css/admin.css?v=<?= (int) @filemtime(APP_ROOT . '/public/assets/css/admin.css') ?>">
</head>
<body>
<header class="topbar">
    <a class="brand" href="/admin"><?= e($museum['name'] ?? 'Museum') ?></a>
    <nav>
        <a href="/admin" class="<?= $nav === 'exhibits' ? 'active' : '' ?>">Exhibits</a>
        <a href="/admin/qr" class="<?= $nav === 'qr' ? 'active' : '' ?>">QR codes</a>
        <a href="/admin/map" class="<?= $nav === 'map' ? 'active' : '' ?>">Map</a>
        <a href="/admin/ai" class="<?= $nav === 'ai' ? 'active' : '' ?>">AI</a>
        <a href="/admin/visitors" class="<?= $nav === 'visitors' ? 'active' : '' ?>">Visitors</a>
        <a href="/admin/settings" class="<?= $nav === 'settings' ? 'active' : '' ?>">Settings</a>
    </nav>
    <form method="post" action="/admin/logout" class="logout">
        <?= csrf_field() ?>
        <a class="who<?= $nav === 'account' ? ' active' : '' ?>" href="/admin/account" title="Account and password"><?= e($user['name'] ?: $user['email']) ?></a>
        <button class="link">Sign out</button>
    </form>
</header>
<main class="page" data-csrf="<?= e(csrf_token()) ?>">
    <?php foreach (take_flashes() as $flash): ?>
        <p class="flash flash-<?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></p>
    <?php endforeach; ?>
    <?= $content ?>
</main>
<script src="/assets/vendor/qrcode.js"></script>
<script src="/assets/js/admin.js?v=<?= (int) @filemtime(APP_ROOT . '/public/assets/js/admin.js') ?>"></script>
</body>
</html>
