<?php
/** @var string $content */
$asset = fn (string $path) => $path . '?v=' . (@filemtime(APP_ROOT . '/public' . $path) ?: 1);
?>
<!doctype html>
<html lang="<?= e($language ?? 'en') ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="<?= e($brand['color']) ?>">
    <title><?= e($title ?? $museum['name']) ?></title>
    <link rel="icon" href="/favicon.ico" sizes="48x48">
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
    <link rel="stylesheet" href="/theme.css?v=<?= e($brand['version']) ?>">
    <link rel="stylesheet" href="<?= e($asset('/assets/css/site.css')) ?>">
</head>
<body class="<?= $nav ? 'has-nav' : '' ?>">
<header class="top">
    <?php if ($back): ?>
        <a class="top-side" href="<?= e($back) ?>" aria-label="<?= e(t('back')) ?>"><?= icon('back', 26) ?></a>
    <?php else: ?>
        <span class="top-side"></span>
    <?php endif; ?>
    <a class="top-brand" href="/tour">
        <?php if ($brand['logo']): ?><img src="<?= e($brand['logo']) ?>" alt=""><?php endif; ?>
        <span><?= e($museum['name']) ?></span>
    </a>
    <span class="top-side top-right">
        <?php if ($showScore): ?><span class="score-chip" title="<?= e(t('score')) ?>"><?= icon('trophy', 16) ?><strong><?= (int) $score ?></strong></span><?php endif; ?>
    </span>
</header>

<?= $content ?>

<?php if ($nav): ?>
    <nav class="tabs" aria-label="<?= e(t('tour')) ?>">
        <a href="/tour" <?= $nav === 'explore' ? 'aria-current="page"' : '' ?>><?= icon('home') ?><span><?= e(t('nav_explore')) ?></span></a>
        <a href="/map" <?= $nav === 'map' ? 'aria-current="page"' : '' ?>><?= icon('map') ?><span><?= e(t('nav_map')) ?></span></a>
        <?php if ($guideOn): ?>
            <a href="/guide" <?= $nav === 'guide' ? 'aria-current="page"' : '' ?>><?= icon('headphones') ?><span><?= e(t('nav_guide')) ?></span></a>
        <?php endif; ?>
        <a href="/challenge" <?= $nav === 'challenge' ? 'aria-current="page"' : '' ?>><?= icon('trophy') ?><span><?= e(t('nav_challenge')) ?></span></a>
    </nav>
<?php endif; ?>
<script src="<?= e($asset('/assets/js/site.js')) ?>"></script>
</body>
</html>
