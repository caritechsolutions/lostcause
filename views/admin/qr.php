<div class="page-head no-print">
    <h1>QR codes</h1>
    <button class="btn btn-primary" data-print>Print</button>
</div>
<p class="muted no-print">Codes point to <code><?= e($baseUrl) ?></code>. Change the tour address in <a href="/admin/settings">Settings</a> before printing if that is not the address visitors will use.</p>

<?php if (!$exhibits): ?>
    <div class="card empty"><p>No exhibits yet.</p></div>
<?php else: ?>
    <div class="qr-grid">
        <?php foreach ($exhibits as $exhibit): ?>
            <figure class="qr-card">
                <canvas class="qr" data-qr="<?= e($baseUrl . '/e/' . $exhibit['code']) ?>" width="660" height="660"
                        aria-label="QR code for <?= e($exhibit['title'] ?: $exhibit['code']) ?>"></canvas>
                <figcaption>
                    <strong><?= e($exhibit['title'] ?: 'Untitled') ?></strong>
                    <?php if ($exhibit['location'] !== ''): ?><span><?= e($exhibit['location']) ?></span><?php endif; ?>
                    <code><?= e($exhibit['code']) ?></code>
                    <?php if ($exhibit['status'] !== 'published'): ?><span class="badge badge-draft no-print">Draft</span><?php endif; ?>
                </figcaption>
            </figure>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
