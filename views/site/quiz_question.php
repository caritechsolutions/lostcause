<main class="quiz">
    <p class="location"><?= e($text['title']) ?> · <?= e(t('question_of', ['n' => $number, 'total' => $total])) ?></p>
    <form method="post" action="/e/<?= e($exhibit['code']) ?>/quiz" class="question">
        <input type="hidden" name="token" value="<?= e($token) ?>">
        <input type="hidden" name="question" value="<?= (int) $question['id'] ?>">
        <fieldset>
            <legend><h1><?= e($question['prompt']) ?></h1></legend>
            <p class="hint"><?= e(t($question['type'] === 'single' ? 'choose_one' : 'choose_all')) ?></p>
            <?php if ($error): ?><p class="notice notice-error" role="alert"><?= e(t('pick_answer')) ?></p><?php endif; ?>
            <?php foreach ($question['options'] as $option): ?>
                <label class="option">
                    <input type="<?= $question['type'] === 'single' ? 'radio' : 'checkbox' ?>" name="option[]" value="<?= (int) $option['id'] ?>">
                    <span><?= e($option['label']) ?></span>
                </label>
            <?php endforeach; ?>
        </fieldset>
        <button class="btn btn-primary btn-big"><?= e(t('submit_answer')) ?></button>
    </form>
</main>
