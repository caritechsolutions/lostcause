<?php $plan = $brand['floorplan']; $radius = round($plan['width'] * 0.032, 1); ?>
<main class="page">
    <div>
        <h1><?= e(t('museum_map')) ?></h1>
        <p class="lead"><?= e(t(!$pins ? 'map_no_pins' : ($canOpen ? 'map_intro' : 'map_intro_locked'))) ?></p>
    </div>

    <svg class="floorplan" viewBox="0 0 <?= (int) $plan['width'] ?> <?= (int) $plan['height'] ?>" role="img" aria-label="<?= e(t('museum_map')) ?>">
        <image href="<?= e($plan['url']) ?>" width="<?= (int) $plan['width'] ?>" height="<?= (int) $plan['height'] ?>"/>
        <?php foreach ($pins as $number => $pin):
            $seen = in_array((int) $pin['id'], $visited, true);
            $cx = round($plan['width'] * $pin['map_x'] / 100, 1);
            $cy = round($plan['height'] * $pin['map_y'] / 100, 1); ?>
            <a <?= $canOpen ? 'href="/e/' . e($pin['code']) . '"' : '' ?> class="pin <?= $seen ? 'pin-seen' : '' ?>"
               data-title="<?= e($pin['title']) ?>" data-where="<?= e($pin['location']) ?>" data-code="<?= e($pin['code']) ?>">
                <title><?= e($pin['title']) ?></title>
                <circle cx="<?= $cx ?>" cy="<?= $cy ?>" r="<?= $radius ?>"/>
                <text x="<?= $cx ?>" y="<?= $cy ?>" font-size="<?= round($radius * 1.1, 1) ?>" dy="0.36em" text-anchor="middle"><?= $number + 1 ?></text>
            </a>
        <?php endforeach; ?>
    </svg>

    <div class="pin-card" id="pin-card" hidden>
        <div class="grow">
            <strong id="pin-title"></strong>
            <span id="pin-where" class="soft"></span>
        </div>
        <?php if ($canOpen): ?><a class="btn btn-accent" id="pin-open" href="#"><?= e(t('open_exhibit')) ?></a><?php endif; ?>
    </div>

    <?php if ($pins): ?>
        <ol class="pin-legend">
            <?php foreach ($pins as $pin): $seen = in_array((int) $pin['id'], $visited, true); ?>
                <li>
                    <?php if ($canOpen): ?><a href="/e/<?= e($pin['code']) ?>"><?= e($pin['title']) ?></a><?php else: ?><?= e($pin['title']) ?><?php endif; ?>
                    <?php if ($seen): ?><span class="seen" title="<?= e(t('visited')) ?>"><?= icon('check', 16) ?></span><?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ol>
    <?php endif; ?>
</main>
