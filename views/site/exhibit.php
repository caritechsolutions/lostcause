<main class="exhibit">
    <?php if ($exhibit['location'] !== ''): ?><p class="location"><?= e($exhibit['location']) ?></p><?php endif; ?>
    <h1><?= e($text['title']) ?></h1>

    <?php foreach ($media as $asset): if ($asset['type'] !== 'video') continue; ?>
        <figure>
            <video controls playsinline preload="metadata" src="<?= e(media_url($asset)) ?>"></video>
            <?php if ($asset['caption'] !== ''): ?><figcaption><?= e($asset['caption']) ?></figcaption><?php endif; ?>
        </figure>
    <?php endforeach; ?>

    <?php foreach ($media as $asset): if ($asset['type'] !== 'audio') continue; ?>
        <figure>
            <audio controls preload="metadata" src="<?= e(media_url($asset)) ?>"></audio>
            <?php if ($asset['caption'] !== ''): ?><figcaption><?= e($asset['caption']) ?></figcaption><?php endif; ?>
        </figure>
    <?php endforeach; ?>

    <?php if (trim($text['description']) !== ''): ?>
        <div class="description"><?= nl2br(e($text['description'])) ?></div>
    <?php endif; ?>

    <?php foreach ($media as $asset): if ($asset['type'] !== 'image') continue; ?>
        <figure>
            <img src="<?= e(media_url($asset)) ?>" alt="<?= e($asset['caption']) ?>" loading="lazy">
            <?php if ($asset['caption'] !== ''): ?><figcaption><?= e($asset['caption']) ?></figcaption><?php endif; ?>
        </figure>
    <?php endforeach; ?>

    <?php if ($guide): ?>
        <section class="guide" id="guide" aria-labelledby="guide-heading"
                 data-ask-url="/e/<?= e($exhibit['code']) ?>/ask" data-token="<?= e($token) ?>"
                 data-thinking="<?= e(t('ask_thinking')) ?>" data-error="<?= e(t('ask_error')) ?>"
                 data-listening="<?= e(t('ask_listening')) ?>" data-mic-denied="<?= e(t('ask_mic_denied')) ?>"
                 data-mic-start="<?= e(t('ask_mic_start')) ?>" data-mic-stop="<?= e(t('ask_mic_stop')) ?>"
                 data-you="<?= e(t('ask_you')) ?>" data-answer="<?= e(t('ask_answer')) ?>">
            <h2 id="guide-heading"><?= e(t('ask_guide')) ?></h2>
            <p class="hint"><?= e(t($guideMic ? 'ask_intro' : 'ask_intro_text')) ?></p>

            <ol class="guide-log" id="guide-log" aria-live="polite">
                <?php foreach ($guideLog as $turn): ?>
                    <li>
                        <p class="guide-q"><span class="who"><?= e(t('ask_you')) ?></span><?= e($turn['question']) ?></p>
                        <p class="guide-a"><span class="who"><?= e(t('ask_answer')) ?></span><?= nl2br(e($turn['answer'])) ?></p>
                    </li>
                <?php endforeach; ?>
            </ol>
            <p class="guide-status" id="guide-status" role="status" hidden></p>
            <audio id="guide-audio" controls preload="none" hidden></audio>

            <form class="guide-form" id="guide-form">
                <input type="text" name="question" id="guide-question" maxlength="<?= GUIDE_MAX_QUESTION_CHARS ?>" autocomplete="off"
                       placeholder="<?= e(t('ask_placeholder')) ?>" aria-label="<?= e(t('ask_placeholder')) ?>">
                <button class="btn btn-primary"><?= e(t('ask_send')) ?></button>
            </form>
            <?php if ($guideMic): ?>
                <button type="button" class="btn btn-big" id="guide-mic" hidden><?= e(t('ask_mic_start')) ?></button>
            <?php endif; ?>
        </section>
    <?php endif; ?>

    <nav class="next-steps">
        <?php if ($hasQuiz && !$quizDone): ?>
            <a class="btn btn-primary btn-big" href="/e/<?= e($exhibit['code']) ?>/quiz"><?= e(t('take_quiz')) ?></a>
        <?php elseif ($hasQuiz): ?>
            <a class="btn btn-big" href="/e/<?= e($exhibit['code']) ?>/quiz"><?= e(t('quiz_done')) ?> ✓</a>
        <?php endif; ?>
        <a class="btn btn-big <?= $hasQuiz && !$quizDone ? '' : 'btn-primary' ?>" href="/scan"><?= e(t('scan_next')) ?></a>
    </nav>
</main>
<?php if ($guide): ?><script src="/assets/js/guide.js"></script><?php endif; ?>
