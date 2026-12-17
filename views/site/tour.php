<section class="hero">
    <img class="hero-img" src="<?= e($brand['hero_explore']) ?>" alt="">
    <a class="hero-profile" href="/profile" aria-label="<?= e(t('profile')) ?>"><?= icon('user', 22) ?></a>
    <div class="hero-text">
        <h1><?= e(t('explore_title')) ?></h1>
        <p><?= e($tagline) ?></p>
    </div>
</section>

<main class="page page-brand">
    <div class="tiles">
        <a class="tile tile-accent" href="/nearby"><?= icon('pin', 40) ?><span><?= e(t('nearby_exhibit')) ?></span></a>
        <a class="tile" href="/scan"><?= icon('scan', 40) ?><span><?= e(t('scan_qr')) ?></span></a>
        <a class="tile" href="/map"><?= icon('map', 40) ?><span><?= e(t('museum_map')) ?></span></a>
        <a class="tile tile-accent" href="/challenge"><?= icon('trophy', 40) ?><span><?= e(t('museum_challenge')) ?></span></a>
    </div>

    <?php if ($exhibits): $seenCount = count(array_filter($exhibits, fn ($e) => in_array((int) $e['id'], $visited, true))); ?>
        <section class="progress" aria-label="<?= e(t('tour')) ?>">
            <p><?= e(t('progress', ['visited' => $seenCount, 'total' => count($exhibits)])) ?></p>
            <progress value="<?= $seenCount ?>" max="<?= count($exhibits) ?>"></progress>
        </section>
    <?php endif; ?>

    <?php if ($showList && $exhibits): ?>
        <section aria-labelledby="exhibits-heading" class="stack-s">
            <h2 id="exhibits-heading"><?= e(t('exhibits')) ?></h2>
            <ul class="exhibit-list">
                <?php foreach ($exhibits as $exhibit): $seen = in_array((int) $exhibit['id'], $visited, true); ?>
                    <li>
                        <a href="/e/<?= e($exhibit['code']) ?>">
                            <span class="grow">
                                <span class="exhibit-name"><?= e($exhibit['title']) ?></span>
                                <?php if ($exhibit['location'] !== ''): ?><span class="exhibit-where"><?= e($exhibit['location']) ?></span><?php endif; ?>
                            </span>
                            <?php if ($seen): ?><span class="seen" title="<?= e(t('visited')) ?>"><?= icon('check', 18) ?></span><?php endif; ?>
                            <?= icon('next', 20) ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    <?php endif; ?>
</main>
