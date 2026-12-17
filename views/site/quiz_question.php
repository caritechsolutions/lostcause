<main class="page">
    <div class="center">
        <h1 class="with-icon"><?= icon('trophy', 30) ?><?= e($heading) ?></h1>
        <p class="lead"><?= e($intro) ?></p>
    </div>

    <form method="post" action="<?= e($url) ?>" class="quiz-card">
        <input type="hidden" name="token" value="<?= e($token) ?>">
        <input type="hidden" name="question" value="<?= (int) $question['id'] ?>">
        <p class="quiz-count"><?= e(t('question_of', ['n' => $number, 'total' => $total])) ?></p>
        <progress value="<?= (int) $number ?>" max="<?= (int) $total ?>"></progress>
        <fieldset>
            <legend>
                <?php if (!empty($question['context'])): ?><span class="soft"><?= e($question['context']) ?></span><?php endif; ?>
                <strong><?= e($question['prompt']) ?></strong>
            </legend>
            <p class="soft"><?= e(t($question['type'] === 'single' ? 'choose_one' : 'choose_all')) ?></p>
            <?php if ($error): ?><p class="notice notice-error" role="alert"><?= e(t('pick_answer')) ?></p><?php endif; ?>
            <?php foreach ($question['options'] as $option): ?>
                <label class="option">
                    <input type="<?= $question['type'] === 'single' ? 'radio' : 'checkbox' ?>" name="option[]" value="<?= (int) $option['id'] ?>">
                    <span><?= e($option['label']) ?></span>
                </label>
            <?php endforeach; ?>
        </fieldset>
        <button class="btn btn-accent btn-big"><span class="grow"><?= e(t('submit_answer')) ?></span><?= icon('next') ?></button>
    </form>
</main>
