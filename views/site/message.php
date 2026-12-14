<main class="message">
    <h1><?= e($heading ?? $title ?? '') ?></h1>
    <p><?= e($message) ?></p>
    <?php if (!empty($backToTour)): ?>
        <p><a class="btn btn-primary" href="/tour"><?= e(t('back_to_tour')) ?></a></p>
    <?php endif; ?>
</main>
