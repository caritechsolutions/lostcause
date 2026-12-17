<main class="page">
    <div>
        <h1><?= e(t('profile_title')) ?></h1>
        <p class="lead"><?= e(t('profile_intro')) ?></p>
    </div>

    <form method="post" action="/profile" class="stack">
        <input type="hidden" name="token" value="<?= e($token) ?>">
        <input type="hidden" name="next" value="<?= e($next) ?>">

        <div class="field">
            <label class="field-label" for="country"><?= icon('globe', 20) ?><?= e(t('profile_country')) ?></label>
            <select id="country" name="country" class="select">
                <option value=""><?= e(t('profile_country_pick')) ?></option>
                <?php foreach ($countries as $code => $name): ?>
                    <option value="<?= e($code) ?>" <?= $visitor['country'] === $code ? 'selected' : '' ?>><?= e($name) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <fieldset class="field">
            <legend class="field-label"><?= icon('calendar', 20) ?><?= e(t('profile_age')) ?></legend>
            <div class="choice-grid">
                <?php foreach (AGE_GROUPS as $value => [$labelKey, $range]): ?>
                    <label class="choice">
                        <input type="radio" name="age_group" value="<?= e($value) ?>" <?= $visitor['age_group'] === $value ? 'checked' : '' ?>>
                        <span class="choice-body"><?= icon('user', 20) ?><strong><?= e(t($labelKey)) ?></strong><small><?= e(t('ages', ['range' => $range])) ?></small></span>
                    </label>
                <?php endforeach; ?>
            </div>
        </fieldset>

        <fieldset class="field">
            <legend class="field-label"><?= icon('user', 20) ?><?= e(t('profile_gender')) ?> <span class="soft">(<?= e(t('optional')) ?>)</span></legend>
            <div class="choice-row">
                <?php foreach (GENDERS as $value => $labelKey): ?>
                    <label class="choice">
                        <input type="radio" name="gender" value="<?= e($value) ?>" <?= $visitor['gender'] === $value ? 'checked' : '' ?>>
                        <span class="choice-body choice-slim"><?= e(t($labelKey)) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
        </fieldset>

        <button class="btn btn-accent btn-big"><span class="grow"><?= e(t('continue')) ?></span><?= icon('next') ?></button>
        <button class="btn btn-quiet" name="skip" value="1" formnovalidate><?= e(t('skip')) ?></button>
    </form>

    <?php if (count($languages) > 1): ?>
        <nav class="lang-inline" aria-label="<?= e(t('language')) ?>">
            <?php foreach ($languages as $code => $name): ?>
                <a href="/profile?lang=<?= e($code) ?>&amp;next=<?= e(rawurlencode($next)) ?>" lang="<?= e($code) ?>" <?= $code === $language ? 'aria-current="true"' : '' ?>><?= e($name) ?></a>
            <?php endforeach; ?>
        </nav>
    <?php endif; ?>
</main>
