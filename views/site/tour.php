<main class="tour">
    <a class="btn btn-primary btn-big" href="/scan"><?= e(t('scan_exhibit')) ?></a>

    <form method="get" action="/go" class="code-form" id="code">
        <label for="code-input"><?= e(t('enter_code')) ?></label>
        <?php if ($codeError): ?><p class="notice notice-error" role="alert"><?= e(t('code_not_found')) ?></p><?php endif; ?>
        <div class="code-row">
            <input id="code-input" type="text" name="code" inputmode="text" autocomplete="off" autocapitalize="characters"
                   spellcheck="false" maxlength="16" required aria-label="<?= e(t('code_label')) ?>">
            <button class="btn"><?= e(t('go')) ?></button>
        </div>
    </form>

    <?php if ($exhibits): ?>
        <section class="progress" aria-label="<?= e(t('tour')) ?>">
            <p><?= e(t('progress', ['visited' => $visitedCount, 'total' => count($exhibits)])) ?></p>
            <progress value="<?= (int) $visitedCount ?>" max="<?= count($exhibits) ?>"></progress>
        </section>
    <?php endif; ?>

    <?php if ($showList && $exhibits): ?>
        <section aria-labelledby="exhibits-heading">
            <h2 id="exhibits-heading"><?= e(t('exhibits')) ?></h2>
            <ul class="exhibit-list">
                <?php foreach ($exhibits as $exhibit): $seen = in_array((int) $exhibit['id'], $visited, true); ?>
                    <li>
                        <a href="/e/<?= e($exhibit['code']) ?>">
                            <span class="exhibit-name"><?= e($exhibit['title']) ?></span>
                            <?php if ($exhibit['location'] !== ''): ?><span class="exhibit-where"><?= e($exhibit['location']) ?></span><?php endif; ?>
                        </a>
                        <?php if ($seen): ?><span class="seen"><?= e(t('visited')) ?></span><?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    <?php endif; ?>
</main>
