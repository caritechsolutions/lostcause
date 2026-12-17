<section class="hero hero-tall">
    <img class="hero-img" src="<?= e($brand['hero_welcome']) ?>" alt="">
    <div class="hero-text">
        <h1><?= e(t('welcome_title')) ?></h1>
        <p><?= e($tagline) ?></p>
    </div>
    <svg class="swoosh" viewBox="0 0 400 46" preserveAspectRatio="none" aria-hidden="true">
        <path class="swoosh-accent" d="M0 30 Q110 54 250 22 T400 6 V46 H0Z"/>
        <path class="swoosh-page" d="M0 40 Q120 60 260 30 T400 18 V46 H0Z"/>
    </svg>
</section>

<main class="page">
    <h2 class="center-title"><?= e(t('choose_language')) ?></h2>
    <div class="lang-list">
        <?php $first = true; foreach ($languages as $code => $name): ?>
            <a class="btn btn-row <?= $first ? 'btn-brand' : '' ?>" lang="<?= e($code) ?>"
               href="/start?lang=<?= e($code) ?>&amp;next=<?= e(rawurlencode($next)) ?>">
                <?= flag($code) ?><span class="grow"><?= e($name) ?></span><?= icon('next') ?>
            </a>
        <?php $first = false; endforeach; ?>
    </div>
</main>
