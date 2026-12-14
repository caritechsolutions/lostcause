<form method="post" action="/admin/login" class="card stack">
    <h1>Sign in</h1>
    <?= csrf_field() ?>
    <label>Email
        <input type="email" name="email" value="<?= e($email) ?>" autocomplete="username" required autofocus>
    </label>
    <label>Password
        <input type="password" name="password" autocomplete="current-password" required>
    </label>
    <button class="btn btn-primary">Sign in</button>
</form>
