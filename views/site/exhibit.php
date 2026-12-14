<header class="bar">
    <span class="museum"><?= e($museum['name']) ?></span>
    <?php if (count($languages) > 1): ?>
        <nav class="langs" aria-label="Language">
            <?php foreach ($languages as $code => $name): ?>
                <a href="?lang=<?= e($code) ?>" lang="<?= e($code) ?>" <?= $code === $language ? 'aria-current="true"' : '' ?>><?= e($name) ?></a>
            <?php endforeach; ?>
        </nav>
    <?php endif; ?>
</header>

<main class="exhibit">
    <?php if ($exhibit['location'] !== ''): ?><p class="location"><?= e($exhibit['location']) ?></p><?php endif; ?>
    <h1><?= e($text['title']) ?></h1>

    <?php foreach ($media as $asset): if ($asset['type'] !== 'video') continue; ?>
        <figure>
            <video controls playsinline preload="metadata" src="<?= e(media_url($asset)) ?>"></video>
            <?php if ($asset['caption'] !== ''): ?><figcaption><?= e($asset['caption']) ?></figcaption><?php endif; ?>
        </figure>
    <?php endforeach; ?>

    <?php foreach ($media as $asset): if ($asset['type'] !== 'audio') continue; ?>
        <figure>
            <audio controls preload="metadata" src="<?= e(media_url($asset)) ?>"></audio>
            <?php if ($asset['caption'] !== ''): ?><figcaption><?= e($asset['caption']) ?></figcaption><?php endif; ?>
        </figure>
    <?php endforeach; ?>

    <?php if (trim($text['description']) !== ''): ?>
        <div class="description"><?= nl2br(e($text['description'])) ?></div>
    <?php endif; ?>

    <?php foreach ($media as $asset): if ($asset['type'] !== 'image') continue; ?>
        <figure>
            <img src="<?= e(media_url($asset)) ?>" alt="<?= e($asset['caption']) ?>" loading="lazy">
            <?php if ($asset['caption'] !== ''): ?><figcaption><?= e($asset['caption']) ?></figcaption><?php endif; ?>
        </figure>
    <?php endforeach; ?>
</main>
