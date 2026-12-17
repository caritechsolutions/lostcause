<main class="page">
    <div class="center">
        <h1><?= e(t('scan_title')) ?></h1>
        <p id="scan-status" class="lead" role="status"
           data-hint="<?= e(t('scan_hint')) ?>"
           data-denied="<?= e(t('scan_denied')) ?>"
           data-unknown="<?= e(t('scan_unknown')) ?>"><?= e(t('scan_starting')) ?></p>
    </div>

    <div class="viewfinder">
        <video id="scan-video" playsinline muted></video>
        <span class="corner c1"></span><span class="corner c2"></span><span class="corner c3"></span><span class="corner c4"></span>
    </div>

    <form method="get" action="/go" class="stack-s" id="code">
        <label for="code-input" class="lead"><?= e(t('enter_code')) ?></label>
        <?php if ($codeError): ?><p class="notice notice-error" role="alert"><?= e(t('code_not_found')) ?></p><?php endif; ?>
        <input id="code-input" class="code-input" type="text" name="code" autocomplete="off" autocapitalize="characters"
               spellcheck="false" maxlength="16" required placeholder="<?= e(t('code_label')) ?>" aria-label="<?= e(t('code_label')) ?>">
        <button class="btn btn-accent btn-big"><?= e(t('go')) ?></button>
    </form>
    <a class="btn btn-big" href="/tour"><?= e(t('cancel')) ?></a>
</main>
<script src="/assets/vendor/jsQR.js"></script>
<script src="/assets/js/scan.js?v=<?= (int) @filemtime(APP_ROOT . '/public/assets/js/scan.js') ?>"></script>
