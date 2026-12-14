<main class="quiz">
    <p class="location"><?= e($text['title']) ?></p>
    <h1><?= e(t('quiz_results')) ?></h1>
    <p class="lead"><?= e(t('quiz_score', ['correct' => $correct, 'total' => $total, 'points' => $points, 'possible' => $possible])) ?></p>
    <p class="tour-score"><?= e(t('tour_score', ['n' => $tourScore])) ?></p>

    <nav class="next-steps">
        <a class="btn btn-primary btn-big" href="/scan"><?= e(t('scan_next')) ?></a>
        <a class="btn btn-big" href="/e/<?= e($exhibit['code']) ?>"><?= e(t('back_to_exhibit')) ?></a>
    </nav>
</main>
