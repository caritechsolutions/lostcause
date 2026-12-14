<main class="welcome">
    <h1><?= e($museum['name']) ?></h1>
    <p class="lead"><?= e(t('welcome_intro')) ?></p>

    <?php if (count($languages) > 1): ?>
        <section aria-labelledby="lang-heading">
            <h2 id="lang-heading"><?= e(t('choose_language')) ?></h2>
            <div class="lang-choices">
                <?php foreach ($languages as $code => $name): ?>
                    <a href="/?lang=<?= e($code) ?>" lang="<?= e($code) ?>" class="choice" <?= $code === $language ? 'aria-current="true"' : '' ?>><?= e($name) ?></a>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <a class="btn btn-primary btn-big" href="/tour"><?= e(t($returning ? 'continue_tour' : 'start_tour')) ?></a>
</main>
