<?php
$narration = $audio[0] ?? null;
$hero = $videos[0] ?? null;
$heroImage = $hero ? null : ($images[0] ?? null);
$gallery = $heroImage ? array_slice($images, 1) : $images;
$moreVideos = array_slice($videos, 1);
$moreAudio = array_slice($audio, 1);
$hasMore = trim($text['more_info']) !== '' || $moreVideos || $moreAudio;
?>
<main class="page page-exhibit <?= $narration ? 'has-player' : '' ?>">
    <div>
        <h1><?= e($text['title']) ?></h1>
        <?php if ($exhibit['location'] !== ''): ?><p class="soft"><?= e($exhibit['location']) ?></p><?php endif; ?>
    </div>

    <?php if ($hero): ?>
        <figure class="media">
            <video controls playsinline preload="metadata" src="<?= e(media_url($hero)) ?>"></video>
            <?php if ($hero['caption'] !== ''): ?><figcaption><?= e($hero['caption']) ?></figcaption><?php endif; ?>
        </figure>
    <?php elseif ($heroImage): ?>
        <figure class="media">
            <img src="<?= e(media_url($heroImage)) ?>" alt="<?= e($heroImage['caption']) ?>">
            <?php if ($heroImage['caption'] !== ''): ?><figcaption><?= e($heroImage['caption']) ?></figcaption><?php endif; ?>
        </figure>
    <?php endif; ?>

    <div class="tabset" data-tabs>
        <div class="tablist" role="tablist">
            <button type="button" role="tab" aria-selected="true" aria-controls="tab-overview" id="t-overview"><?= e(t('tab_overview')) ?></button>
            <?php if ($gallery): ?><button type="button" role="tab" aria-selected="false" aria-controls="tab-images" id="t-images"><?= e(t('tab_images')) ?></button><?php endif; ?>
            <?php if ($hasMore): ?><button type="button" role="tab" aria-selected="false" aria-controls="tab-more" id="t-more"><?= e(t('tab_more')) ?></button><?php endif; ?>
        </div>

        <section id="tab-overview" role="tabpanel" aria-labelledby="t-overview" class="prose">
            <?= nl2br(e($text['description'])) ?>
        </section>

        <?php if ($gallery): ?>
            <section id="tab-images" role="tabpanel" aria-labelledby="t-images" class="gallery">
                <?php foreach ($gallery as $asset): ?>
                    <figure class="media">
                        <img src="<?= e(media_url($asset)) ?>" alt="<?= e($asset['caption']) ?>" loading="lazy">
                        <?php if ($asset['caption'] !== ''): ?><figcaption><?= e($asset['caption']) ?></figcaption><?php endif; ?>
                    </figure>
                <?php endforeach; ?>
            </section>
        <?php endif; ?>

        <?php if ($hasMore): ?>
            <section id="tab-more" role="tabpanel" aria-labelledby="t-more" class="stack">
                <?php if (trim($text['more_info']) !== ''): ?><div class="prose"><?= nl2br(e($text['more_info'])) ?></div><?php endif; ?>
                <?php foreach ($moreVideos as $asset): ?>
                    <figure class="media">
                        <video controls playsinline preload="metadata" src="<?= e(media_url($asset)) ?>"></video>
                        <?php if ($asset['caption'] !== ''): ?><figcaption><?= e($asset['caption']) ?></figcaption><?php endif; ?>
                    </figure>
                <?php endforeach; ?>
                <?php foreach ($moreAudio as $asset): ?>
                    <figure class="media">
                        <audio controls preload="metadata" src="<?= e(media_url($asset)) ?>"></audio>
                        <?php if ($asset['caption'] !== ''): ?><figcaption><?= e($asset['caption']) ?></figcaption><?php endif; ?>
                    </figure>
                <?php endforeach; ?>
            </section>
        <?php endif; ?>
    </div>

    <nav class="stack-s">
        <?php if ($guideOn): ?>
            <a class="btn btn-brand btn-big" href="/guide?e=<?= e($exhibit['code']) ?>"><?= icon('chat') ?><span class="grow"><?= e(t('ask_guide')) ?></span><?= icon('next') ?></a>
        <?php endif; ?>
        <?php if ($hasQuiz): ?>
            <a class="btn <?= $quizDone ? '' : 'btn-accent' ?> btn-big" href="/e/<?= e($exhibit['code']) ?>/quiz">
                <?= icon($quizDone ? 'check' : 'trophy') ?><span class="grow"><?= e(t($quizDone ? 'quiz_done' : 'take_quiz')) ?></span><?= icon('next') ?>
            </a>
        <?php endif; ?>
        <a class="btn btn-big" href="/scan"><?= icon('scan') ?><span class="grow"><?= e(t('scan_next')) ?></span><?= icon('next') ?></a>
    </nav>
</main>

<?php if ($narration): ?>
    <div class="player" data-player>
        <audio preload="metadata" src="<?= e(media_url($narration)) ?>"></audio>
        <button type="button" class="player-button" data-toggle aria-label="<?= e(t('play')) ?>"
                data-play="<?= e(t('play')) ?>" data-pause="<?= e(t('pause')) ?>">
            <span data-icon-play><?= icon('play', 26) ?></span><span data-icon-pause hidden><?= icon('pause', 26) ?></span>
        </button>
        <div class="grow">
            <strong><?= e(t('listen_story')) ?></strong>
            <div class="player-line"><span data-time>0:00</span><progress value="0" max="1" data-progress></progress></div>
        </div>
        <?= icon('headphones', 26) ?>
    </div>
<?php endif; ?>
