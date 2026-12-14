<?php /** @var string $content */ ?>
<!doctype html>
<html lang="<?= e($language ?? 'en') ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'Museum tour') ?></title>
    <link rel="stylesheet" href="/assets/css/site.css">
</head>
<body>
<?= $content ?>
</body>
</html>
