<?php
$isNew = $question['id'] === null;
$base = '/admin/exhibits/' . (int) $exhibit['id'];
$action = $base . '/questions/' . ($isNew ? 'new' : (int) $question['id']);
$default = $museum['default_language'];
?>
<div class="page-head">
    <h1><?= $isNew ? 'Add question' : 'Edit question' ?></h1>
    <a href="<?= e($base) ?>#quiz">Back to <?= e($exhibitTitle ?: 'exhibit') ?></a>
</div>

<form method="post" action="<?= e($action) ?>" class="card stack">
    <?= csrf_field() ?>
    <div class="row">
        <label>Question type
            <select name="type">
                <?php foreach (QUIZ_TYPES as $value => $label): ?>
                    <option value="<?= e($value) ?>" <?= $question['type'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label class="narrow">Points
            <input type="number" name="points" value="<?= (int) $question['points'] ?>" min="0" max="1000">
        </label>
        <label class="narrow">Order
            <input type="number" name="sort_order" value="<?= (int) $question['sort_order'] ?>">
        </label>
    </div>

    <fieldset>
        <legend>Question</legend>
        <?php foreach ($languages as $code => $name): ?>
            <label><?= e($name) ?><?= $code === $default ? ' (default)' : '' ?>
                <textarea name="prompt[<?= e($code) ?>]" rows="2" <?= $code === $default ? 'required' : '' ?>><?= e($question['prompts'][$code] ?? '') ?></textarea>
            </label>
        <?php endforeach; ?>
    </fieldset>

    <fieldset>
        <legend>Answers</legend>
        <p class="muted">Fill in at least two. Rows left empty in <?= e($languages[$default]) ?> are ignored. Tick the correct answer or answers.</p>
        <?php for ($row = 0; $row < QUIZ_MAX_OPTIONS; $row++): $option = $question['options'][$row] ?? ['correct' => false, 'labels' => []]; ?>
            <div class="answer-row">
                <label class="check answer-correct">
                    <input type="checkbox" name="correct[]" value="<?= $row ?>" <?= $option['correct'] ? 'checked' : '' ?>>
                    Correct
                </label>
                <div class="answer-labels">
                    <?php foreach ($languages as $code => $name): ?>
                        <label><span class="muted">Answer <?= $row + 1 ?> · <?= e($name) ?></span>
                            <input type="text" name="label[<?= $row ?>][<?= e($code) ?>]" value="<?= e($option['labels'][$code] ?? '') ?>" maxlength="255">
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endfor; ?>
    </fieldset>

    <div class="actions"><button class="btn btn-primary">Save question</button></div>
</form>

<?php if (!$isNew): ?>
    <form method="post" action="<?= e($action) ?>/delete" class="danger-zone" data-confirm="Delete this question? Visitors' answers to it are removed too.">
        <?= csrf_field() ?>
        <button class="link danger">Delete this question</button>
    </form>
<?php endif; ?>
