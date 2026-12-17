<main class="page page-brand center">
    <?php if ($exhibit): ?>
        <div class="pulse"><?= icon('signal', 64) ?></div>
        <div>
            <h1><?= e(t('nearby_title')) ?></h1>
            <p class="lead"><?= e(t('nearby_intro')) ?></p>
        </div>
        <article class="story-card">
            <?php if ($image): ?><img src="<?= e($image) ?>" alt=""><?php endif; ?>
            <div>
                <h2><?= e($exhibit['title']) ?></h2>
                <p><?= e(teaser($exhibit['description'])) ?></p>
            </div>
        </article>
        <a class="btn btn-accent btn-big" href="/e/<?= e($exhibit['code']) ?>"><?= icon('headphones') ?><span class="grow"><?= e(t('hear_story')) ?></span><?= icon('next') ?></a>
        <a class="btn btn-big" href="/tour"><?= e(t('not_now')) ?></a>
    <?php else: ?>
        <div class="pulse"><?= icon('trophy', 64) ?></div>
        <div>
            <h1><?= e(t('nearby_done_title')) ?></h1>
            <p class="lead"><?= e(t('nearby_done_text')) ?></p>
        </div>
        <a class="btn btn-accent btn-big" href="/challenge"><?= icon('trophy') ?><span class="grow"><?= e(t('museum_challenge')) ?></span><?= icon('next') ?></a>
        <a class="btn btn-big" href="/tour"><?= e(t('back_to_tour')) ?></a>
    <?php endif; ?>
</main>
