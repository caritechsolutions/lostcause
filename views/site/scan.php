<main class="scan">
    <h1><?= e(t('scan_title')) ?></h1>
    <p id="scan-status" class="scan-status" role="status"
       data-hint="<?= e(t('scan_hint')) ?>"
       data-denied="<?= e(t('scan_denied')) ?>"
       data-unknown="<?= e(t('scan_unknown')) ?>"><?= e(t('scan_starting')) ?></p>

    <div class="viewfinder">
        <video id="scan-video" playsinline muted></video>
    </div>

    <form method="get" action="/go" class="code-form">
        <label for="code-input"><?= e(t('enter_code')) ?></label>
        <div class="code-row">
            <input id="code-input" type="text" name="code" autocomplete="off" autocapitalize="characters"
                   spellcheck="false" maxlength="16" required aria-label="<?= e(t('code_label')) ?>">
            <button class="btn"><?= e(t('go')) ?></button>
        </div>
    </form>

    <a class="btn" href="/tour"><?= e(t('cancel')) ?></a>
</main>
<script src="/assets/vendor/jsQR.js"></script>
<script src="/assets/js/scan.js"></script>
