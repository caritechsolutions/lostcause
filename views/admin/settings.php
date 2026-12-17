<div class="page-head"><h1>Settings</h1></div>

<form method="post" action="/admin/settings" enctype="multipart/form-data" class="card stack">
    <?= csrf_field() ?>
    <label>Museum name
        <input type="text" name="name" value="<?= e($museum['name']) ?>" maxlength="190" required>
    </label>
    <label>Tour address
        <input type="url" name="public_url" value="<?= e($museum['public_url']) ?>" placeholder="https://tour.example.com">
        <span class="hint">The address visitors' devices use to reach this server. QR codes are built from it. Leave empty to use the address you are browsing now.</span>
    </label>
    <fieldset>
        <legend>Languages</legend>
        <div class="checks">
            <?php foreach ($known as $code => $name): ?>
                <label class="check">
                    <input type="checkbox" name="languages[]" value="<?= e($code) ?>" <?= isset($enabled[$code]) ? 'checked' : '' ?>>
                    <?= e($name) ?>
                </label>
            <?php endforeach; ?>
        </div>
        <label>Default language
            <select name="default_language">
                <?php foreach ($known as $code => $name): ?>
                    <option value="<?= e($code) ?>" <?= $code === $museum['default_language'] ? 'selected' : '' ?>><?= e($name) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
    </fieldset>
    <fieldset>
        <legend>Branding</legend>
        <div class="row">
            <label>Main colour
                <input type="color" name="color_brand" value="<?= e($brand['color']) ?>">
                <span class="hint">Top bar, buttons and the Explore screen.</span>
            </label>
            <label>Accent colour
                <input type="color" name="color_accent" value="<?= e($brand['accent']) ?>">
                <span class="hint">Highlights and main action buttons.</span>
            </label>
        </div>
        <?php foreach (['logo' => ['Logo', 'logo_path', 'Shown beside the museum name in the top bar. A PNG with a transparent background works best.'], 'hero_welcome' => ['Welcome image', 'hero_welcome_path', 'The large picture on the language screen.'], 'hero_explore' => ['Explore image', 'hero_explore_path', 'The picture at the top of the Explore screen.']] as $field => [$label, $setting, $help]): $current = $s[$setting] ?? ''; ?>
            <div class="image-field">
                <?php if ($current !== ''): ?><img src="/media/<?= e($current) ?>" alt=""><?php endif; ?>
                <label><?= e($label) ?>
                    <input type="file" name="<?= e($field) ?>" accept="image/jpeg,image/png,image/webp">
                    <span class="hint"><?= e($help) ?><?= $current === '' && $field !== 'logo' ? ' A built-in illustration is used until you upload one.' : '' ?></span>
                </label>
                <?php if ($current !== ''): ?><label class="check"><input type="checkbox" name="<?= e($field) ?>_remove" value="1"> Remove</label><?php endif; ?>
            </div>
        <?php endforeach; ?>
        <?php foreach ($languages as $code => $name): ?>
            <div class="row">
                <label>Welcome line · <?= e($name) ?>
                    <input type="text" name="tagline_welcome[<?= e($code) ?>]" value="<?= e($s['tagline_welcome_' . $code] ?? '') ?>" maxlength="200" placeholder="Leave empty for the standard line">
                </label>
                <label>Explore line · <?= e($name) ?>
                    <input type="text" name="tagline_explore[<?= e($code) ?>]" value="<?= e($s['tagline_explore_' . $code] ?? '') ?>" maxlength="200" placeholder="Leave empty for the standard line">
                </label>
            </div>
        <?php endforeach; ?>
    </fieldset>

    <fieldset>
        <legend>Visitor tour</legend>
        <label class="check">
            <input type="checkbox" name="show_exhibit_list" value="1" <?= $museum['show_exhibit_list'] ? 'checked' : '' ?>>
            Show visitors a list of exhibits they can open without scanning
        </label>
        <span class="hint">When off, visitors reach an exhibit only by scanning its QR code or typing the code printed under it.</span>
        <label>Quiz score
            <select name="score_display">
                <option value="always" <?= $museum['score_display'] === 'always' ? 'selected' : '' ?>>Show the running score throughout the tour</option>
                <option value="quiz_end" <?= $museum['score_display'] === 'quiz_end' ? 'selected' : '' ?>>Show the score only at the end of each quiz</option>
            </select>
        </label>
        <span class="hint">Question type and points are set on each quiz question, under the exhibit.</span>
    </fieldset>
    <div class="actions"><button class="btn btn-primary">Save settings</button></div>
</form>
