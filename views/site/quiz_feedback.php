<?php
$isCorrect = (int) $answer['is_correct'] === 1;
$right = array_values(array_filter($question['options'], fn ($option) => $option['is_correct']));
?>
<main class="quiz">
    <p class="location"><?= e($text['title']) ?></p>
    <div class="result <?= $isCorrect ? 'result-correct' : 'result-incorrect' ?>" role="status">
        <h1><?= e(t($isCorrect ? 'correct' : 'incorrect')) ?></h1>
        <?php if ($isCorrect && (int) $answer['points_awarded'] > 0): ?>
            <p class="earned"><?= e(t('points_earned', ['n' => (int) $answer['points_awarded']])) ?></p>
        <?php endif; ?>
    </div>

    <section class="recap">
        <p class="recap-question"><?= e($question['prompt']) ?></p>
        <h2><?= e(t(count($right) === 1 ? 'correct_answer' : 'correct_answers')) ?></h2>
        <ul>
            <?php foreach ($right as $option): ?><li><?= e($option['label']) ?></li><?php endforeach; ?>
        </ul>
    </section>

    <a class="btn btn-primary btn-big" href="/e/<?= e($exhibit['code']) ?>/quiz"><?= e(t($hasMore ? 'next_question' : 'see_results')) ?></a>
</main>
