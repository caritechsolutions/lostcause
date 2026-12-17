<main class="page center">
    <div class="pulse pulse-accent"><?= icon('trophy', 64) ?></div>
    <div>
        <h1><?= e(t('quiz_results')) ?></h1>
        <p class="lead"><?= e(t('quiz_score', ['correct' => $correct, 'total' => $total, 'points' => $points, 'possible' => $possible])) ?></p>
    </div>
    <p class="tour-score"><?= e(t('tour_score', ['n' => $tourScore])) ?></p>
    <a class="btn btn-accent btn-big" href="/scan"><?= icon('scan') ?><span class="grow"><?= e(t('scan_next')) ?></span><?= icon('next') ?></a>
    <a class="btn btn-big" href="<?= e($doneUrl) ?>"><?= e($doneText) ?></a>
</main>
