<div class="page-head"><h1>Settings</h1></div>

<form method="post" action="/admin/settings" class="card stack">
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
    <div class="actions"><button class="btn btn-primary">Save settings</button></div>
</form>
