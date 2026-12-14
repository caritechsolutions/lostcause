<div class="page-head"><h1>Account</h1></div>

<form method="post" action="/admin/account" class="card stack form-narrow">
    <?= csrf_field() ?>
    <h2>Change password</h2>
    <p class="muted">Signed in as <?= e($user['email']) ?></p>
    <label>Current password
        <input type="password" name="current_password" autocomplete="current-password" required>
    </label>
    <label>New password
        <input type="password" name="new_password" autocomplete="new-password" minlength="<?= PASSWORD_MIN_LENGTH ?>" required>
        <span class="hint">At least <?= PASSWORD_MIN_LENGTH ?> characters.</span>
    </label>
    <label>Confirm new password
        <input type="password" name="confirm_password" autocomplete="new-password" minlength="<?= PASSWORD_MIN_LENGTH ?>" required>
    </label>
    <div class="actions"><button class="btn btn-primary">Change password</button></div>
</form>
