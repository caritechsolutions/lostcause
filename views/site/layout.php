<?php /** @var string $content */ ?>
<!doctype html>
<html lang="<?= e($language ?? 'en') ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#17212b">
    <title><?= e($title ?? 'Museum tour') ?></title>
    <link rel="icon" href="/favicon.ico" sizes="48x48">
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
    <link rel="stylesheet" href="/assets/css/site.css">
</head>
<body>
<?php if (!empty($museum)): ?>
    <header class="bar">
        <a class="museum" href="/tour"><?= e($museum['name']) ?></a>
        <?php if (!empty($showScore)): ?>
            <span class="score-chip"><?= e(t('score')) ?> <strong><?= (int) $score ?></strong></span>
        <?php endif; ?>
    </header>
    <?php if (!empty($showLangs) && count($languages) > 1): ?>
        <nav class="langs" aria-label="<?= e(t('language')) ?>">
            <?php foreach ($languages as $code => $name): ?>
                <a href="?lang=<?= e($code) ?>" lang="<?= e($code) ?>" <?= $code === $language ? 'aria-current="true"' : '' ?>><?= e($name) ?></a>
            <?php endforeach; ?>
        </nav>
    <?php endif; ?>
<?php endif; ?>
<?= $content ?>
</body>
</html>
