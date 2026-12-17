<?php
$isCorrect = (int) $answer['is_correct'] === 1;
$right = array_values(array_filter($question['options'], fn ($option) => $option['is_correct']));
?>
<main class="page">
    <div class="center">
        <h1 class="with-icon"><?= icon('trophy', 30) ?><?= e($heading) ?></h1>
    </div>
    <div class="quiz-card">
        <div class="result <?= $isCorrect ? 'result-correct' : 'result-incorrect' ?>" role="status">
            <strong><?= e(t($isCorrect ? 'correct' : 'incorrect')) ?></strong>
            <?php if ($isCorrect && (int) $answer['points_awarded'] > 0): ?>
                <span><?= e(t('points_earned', ['n' => (int) $answer['points_awarded']])) ?></span>
            <?php endif; ?>
        </div>
        <p class="soft"><?= e($question['prompt']) ?></p>
        <div>
            <h2><?= e(t(count($right) === 1 ? 'correct_answer' : 'correct_answers')) ?></h2>
            <ul class="answers">
                <?php foreach ($right as $option): ?><li><?= icon('check', 18) ?><?= e($option['label']) ?></li><?php endforeach; ?>
            </ul>
        </div>
        <a class="btn btn-accent btn-big" href="<?= e($url) ?>"><span class="grow"><?= e(t($hasMore ? 'next_question' : 'see_results')) ?></span><?= icon('next') ?></a>
    </div>
</main>
