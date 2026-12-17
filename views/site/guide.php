<main class="page page-guide" id="guide"
      data-ask-url="<?= e($askUrl) ?>" data-token="<?= e($token) ?>"
      data-thinking="<?= e(t('ask_thinking')) ?>" data-error="<?= e(t('ask_error')) ?>"
      data-listening="<?= e(t('ask_listening')) ?>" data-mic-denied="<?= e(t('ask_mic_denied')) ?>"
      data-you="<?= e(t('ask_you')) ?>" data-answer="<?= e(t('ask_answer')) ?>">
    <div class="center">
        <h1><?= e(t('ask_title')) ?></h1>
        <p class="lead"><?= e(t($exhibit ? 'ask_intro_exhibit' : 'ask_intro_museum')) ?></p>
        <?php if ($exhibit): ?><p class="soft"><?= e($text['title']) ?></p><?php endif; ?>
    </div>

    <div class="guide-stage">
        <svg class="swoosh" viewBox="0 0 400 46" preserveAspectRatio="none" aria-hidden="true">
            <path class="swoosh-accent" d="M0 34 Q100 4 200 20 T400 8 V46 H0Z"/>
            <path class="swoosh-brand" d="M0 42 Q110 12 210 28 T400 18 V46 H0Z"/>
        </svg>
        <img class="guide-face" src="/assets/img/guide.svg" alt="">
    </div>

    <div class="guide-body">
        <?php if ($suggestions): ?>
            <ul class="suggestions" id="guide-suggestions">
                <?php foreach ($suggestions as $suggestion): ?>
                    <li><button type="button" data-suggest><?= icon('chat', 20) ?><span><?= e($suggestion) ?></span></button></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <ol class="guide-log" id="guide-log" aria-live="polite">
            <?php foreach ($log as $turn): ?>
                <li>
                    <p class="guide-q"><span class="who"><?= e(t('ask_you')) ?></span><?= e($turn['question']) ?></p>
                    <p class="guide-a"><span class="who"><?= e(t('ask_answer')) ?></span><?= nl2br(e($turn['answer'])) ?></p>
                </li>
            <?php endforeach; ?>
        </ol>
        <p class="guide-status" id="guide-status" role="status" hidden></p>
        <audio id="guide-audio" controls preload="none" hidden></audio>

        <form class="ask-bar" id="guide-form">
            <?php if ($canListen): ?>
                <button type="button" class="ask-icon" id="guide-mic" hidden aria-label="<?= e(t('ask_mic_start')) ?>"
                        data-start="<?= e(t('ask_mic_start')) ?>" data-stop="<?= e(t('ask_mic_stop')) ?>"><?= icon('mic') ?></button>
            <?php endif; ?>
            <input type="text" name="question" id="guide-question" maxlength="<?= GUIDE_MAX_QUESTION_CHARS ?>" autocomplete="off"
                   placeholder="<?= e(t('ask_placeholder')) ?>" aria-label="<?= e(t('ask_placeholder')) ?>">
            <button class="ask-send" aria-label="<?= e(t('ask_send')) ?>"><?= icon('next') ?></button>
        </form>
    </div>
</main>
<script src="/assets/js/guide.js?v=<?= (int) @filemtime(APP_ROOT . '/public/assets/js/guide.js') ?>"></script>
