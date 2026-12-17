<?php $radius = round($plan['width'] * 0.032, 1); ?>
<div class="page-head"><h1>Museum map</h1></div>

<section class="card stack">
    <h2>Floor plan</h2>
    <p class="muted"><?= $custom ? 'Your uploaded floor plan is in use.' : 'A placeholder floor plan is in use. Upload your own to replace it.' ?> JPG, PNG or WebP, up to <?= e(human_size(BRAND_IMAGE_MAX_BYTES)) ?>.</p>
    <form method="post" action="/admin/map/plan" enctype="multipart/form-data" class="row">
        <?= csrf_field() ?>
        <label>Floor plan image
            <input type="file" name="plan" accept="image/jpeg,image/png,image/webp">
        </label>
        <div class="actions row-end">
            <button class="btn">Upload</button>
            <?php if ($custom): ?><button class="btn" name="use_placeholder" value="1">Use the placeholder</button><?php endif; ?>
        </div>
    </form>
</section>

<form method="post" action="/admin/map" class="card stack" id="map-editor">
    <?= csrf_field() ?>
    <h2>Pins</h2>
    <p class="muted">Choose an exhibit in the list, then click its position on the plan. Click again to move it. Save when you are done.</p>

    <svg class="floorplan" viewBox="0 0 <?= (int) $plan['width'] ?> <?= (int) $plan['height'] ?>" data-radius="<?= $radius ?>"
         data-width="<?= (int) $plan['width'] ?>" data-height="<?= (int) $plan['height'] ?>" role="img" aria-label="Floor plan">
        <image href="<?= e($plan['url']) ?>" width="<?= (int) $plan['width'] ?>" height="<?= (int) $plan['height'] ?>"/>
        <?php foreach ($exhibits as $number => $exhibit): $placed = $exhibit['map_x'] !== null; ?>
            <g class="pin" data-pin="<?= (int) $exhibit['id'] ?>" <?= $placed ? '' : 'hidden' ?>>
                <circle cx="<?= $placed ? round($plan['width'] * $exhibit['map_x'] / 100, 1) : 0 ?>" cy="<?= $placed ? round($plan['height'] * $exhibit['map_y'] / 100, 1) : 0 ?>" r="<?= $radius ?>"/>
                <text x="<?= $placed ? round($plan['width'] * $exhibit['map_x'] / 100, 1) : 0 ?>" y="<?= $placed ? round($plan['height'] * $exhibit['map_y'] / 100, 1) : 0 ?>"
                      font-size="<?= round($radius * 1.1, 1) ?>" dy="0.36em" text-anchor="middle"><?= $number + 1 ?></text>
            </g>
        <?php endforeach; ?>
    </svg>

    <?php if (!$exhibits): ?>
        <p class="muted">Add exhibits first, then place them here.</p>
    <?php else: ?>
        <ol class="pin-picker">
            <?php foreach ($exhibits as $number => $exhibit): ?>
                <li>
                    <label class="check">
                        <input type="radio" name="pick" value="<?= (int) $exhibit['id'] ?>" <?= $number === 0 ? 'checked' : '' ?>>
                        <span><?= e($exhibit['title'] ?: 'Untitled') ?><?php if ($exhibit['status'] !== 'published'): ?> <span class="badge badge-draft">Draft</span><?php endif; ?></span>
                    </label>
                    <span class="muted" data-state="<?= (int) $exhibit['id'] ?>"><?= $exhibit['map_x'] !== null ? 'On the map' : 'Not placed' ?></span>
                    <button type="button" class="link danger" data-unpin="<?= (int) $exhibit['id'] ?>" <?= $exhibit['map_x'] !== null ? '' : 'hidden' ?>>Remove pin</button>
                    <input type="hidden" name="x[<?= (int) $exhibit['id'] ?>]" value="<?= e((string) ($exhibit['map_x'] ?? '')) ?>">
                    <input type="hidden" name="y[<?= (int) $exhibit['id'] ?>]" value="<?= e((string) ($exhibit['map_y'] ?? '')) ?>">
                </li>
            <?php endforeach; ?>
        </ol>
        <div class="actions"><button class="btn btn-primary">Save pins</button></div>
    <?php endif; ?>
</form>
