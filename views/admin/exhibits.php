<div class="page-head">
    <h1>Exhibits</h1>
    <a class="btn btn-primary" href="/admin/exhibits/new">Add exhibit</a>
</div>

<?php if (!$exhibits): ?>
    <div class="card empty">
        <p>No exhibits yet. Add the first one, upload its media, then print its QR code.</p>
    </div>
<?php else: ?>
    <div class="card table-wrap">
        <table>
            <thead>
            <tr><th>Title</th><th>Location</th><th>Code</th><th>Media</th><th>Status</th><th></th></tr>
            </thead>
            <tbody>
            <?php foreach ($exhibits as $exhibit): ?>
                <tr>
                    <td><a href="/admin/exhibits/<?= (int) $exhibit['id'] ?>"><?= e($exhibit['title'] ?: 'Untitled') ?></a></td>
                    <td><?= e($exhibit['location']) ?></td>
                    <td><code><?= e($exhibit['code']) ?></code></td>
                    <td><?= (int) $exhibit['media_count'] ?></td>
                    <td><span class="badge badge-<?= e($exhibit['status']) ?>"><?= e(ucfirst($exhibit['status'])) ?></span></td>
                    <td class="right">
                        <?php if ($exhibit['status'] === 'published'): ?>
                            <a href="/e/<?= e($exhibit['code']) ?>" target="_blank" rel="noopener">View</a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
