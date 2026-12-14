<?php /** @var string $content */ ?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign in · Admin</title>
    <link rel="stylesheet" href="/assets/css/admin.css">
</head>
<body class="bare">
<main class="page page-narrow">
    <?php foreach (take_flashes() as $flash): ?>
        <p class="flash flash-<?= e($flash['type']) ?>" role="alert"><?= e($flash['message']) ?></p>
    <?php endforeach; ?>
    <?= $content ?>
</main>
</body>
</html>
