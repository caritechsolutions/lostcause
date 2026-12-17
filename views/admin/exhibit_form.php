<?php
$isNew = $exhibit['id'] === null;
$action = $isNew ? '/admin/exhibits' : '/admin/exhibits/' . (int) $exhibit['id'];
?>
<div class="page-head">
    <h1><?= $isNew ? 'Add exhibit' : 'Edit exhibit' ?></h1>
    <a href="/admin">Back to exhibits</a>
</div>

<form method="post" action="<?= e($action) ?>" class="card stack">
    <?= csrf_field() ?>
    <div class="row">
        <label>Location in the museum
            <input type="text" name="location" value="<?= e($exhibit['location']) ?>" maxlength="190" placeholder="Gallery 2, east wall">
        </label>
        <label class="narrow">Order
            <input type="number" name="sort_order" value="<?= (int) $exhibit['sort_order'] ?>">
        </label>
        <label class="narrow">Status
            <select name="status">
                <option value="draft" <?= $exhibit['status'] === 'draft' ? 'selected' : '' ?>>Draft</option>
                <option value="published" <?= $exhibit['status'] === 'published' ? 'selected' : '' ?>>Published</option>
            </select>
        </label>
    </div>

    <?php foreach ($languages as $code => $name): $t = $translations[$code] ?? ['title' => '', 'description' => '', 'knowledge' => '']; ?>
        <fieldset>
            <legend><?= e($name) ?><?= $code === $museum['default_language'] ? ' (default)' : '' ?></legend>
            <label>Title
                <input type="text" name="title[<?= e($code) ?>]" value="<?= e($t['title']) ?>" maxlength="190"
                    <?= $code === $museum['default_language'] ? 'required' : '' ?>>
            </label>
            <label>Description
                <textarea name="description[<?= e($code) ?>]" rows="6"><?= e($t['description']) ?></textarea>
            </label>
            <label>More information
                <textarea name="more_info[<?= e($code) ?>]" rows="3" placeholder="Optional extra text for the exhibit's More Info tab"><?= e($t['more_info'] ?? '') ?></textarea>
            </label>
            <label>Guide knowledge
                <textarea name="knowledge[<?= e($code) ?>]" rows="3" placeholder="Extra approved facts the AI guide may use to answer questions"><?= e($t['knowledge'] ?? '') ?></textarea>
                <span class="hint">Not shown to visitors. The guide answers only from the description, More information and these facts.</span>
            </label>
            <label>Suggested questions
                <textarea name="suggestions[<?= e($code) ?>]" rows="3" placeholder="One question per line, up to four"><?= e($t['suggestions'] ?? '') ?></textarea>
                <span class="hint">Offered as one-tap questions when a visitor asks the guide about this exhibit.</span>
            </label>
        </fieldset>
    <?php endforeach; ?>

    <div class="actions">
        <button class="btn btn-primary"><?= $isNew ? 'Create exhibit' : 'Save exhibit' ?></button>
    </div>
</form>

<?php if (!$isNew): ?>
    <section class="card stack" id="media">
        <h2>Media</h2>
        <?php if (!$media): ?>
            <p class="muted">No media yet.</p>
        <?php else: ?>
            <ul class="media-list">
                <?php foreach ($media as $asset): ?>
                    <li>
                        <?php if ($asset['type'] === 'image'): ?>
                            <img src="<?= e(media_url($asset)) ?>" alt="" loading="lazy">
                        <?php else: ?>
                            <span class="media-kind"><?= e(ucfirst($asset['type'])) ?></span>
                        <?php endif; ?>
                        <div class="media-meta">
                            <a href="<?= e(media_url($asset)) ?>" target="_blank" rel="noopener"><?= e($asset['caption'] ?: basename($asset['file_path'])) ?></a>
                            <span class="muted">
                                <?= e($asset['source'] === 'tts' ? 'AI narration' : ucfirst($asset['type'])) ?> · <?= e(human_size((int) $asset['size_bytes'])) ?> ·
                                <?= e($asset['language'] ? ($languages[$asset['language']] ?? $asset['language']) : 'All languages') ?>
                            </span>
                        </div>
                        <form method="post" action="/admin/exhibits/<?= (int) $exhibit['id'] ?>/media/<?= (int) $asset['id'] ?>/delete"
                              data-confirm="Remove this file?">
                            <?= csrf_field() ?>
                            <button class="link danger">Remove</button>
                        </form>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <div class="upload stack">
            <h3>AI narration</h3>
            <?php if ($canNarrate): ?>
                <p class="muted">Reads the saved title and description aloud in the chosen voice. Generating again replaces the earlier generated narration for that language.</p>
                <div class="actions">
                    <?php foreach ($languages as $code => $name): ?>
                        <form method="post" action="/admin/exhibits/<?= (int) $exhibit['id'] ?>/narration" data-busy="Generating…">
                            <?= csrf_field() ?>
                            <input type="hidden" name="language" value="<?= e($code) ?>">
                            <button class="btn">Generate <?= e($name) ?></button>
                        </form>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="muted">Set up a voice provider under <a href="/admin/ai">AI</a> to generate narration from the exhibit text.</p>
            <?php endif; ?>
        </div>

        <form method="post" action="/admin/exhibits/<?= (int) $exhibit['id'] ?>/media" enctype="multipart/form-data" class="upload stack">
            <?= csrf_field() ?>
            <h3>Upload a file</h3>
            <label>File
                <input type="file" name="file" required data-max-bytes="<?= max_upload_bytes() ?>"
                       accept="video/mp4,video/webm,image/jpeg,image/png,image/webp,audio/mpeg,audio/mp4,audio/wav,audio/ogg,.m4a">
            </label>
            <div class="row">
                <label>Caption
                    <input type="text" name="caption" maxlength="255">
                </label>
                <label class="narrow">Shown in
                    <select name="language">
                        <option value="">All languages</option>
                        <?php foreach ($languages as $code => $name): ?>
                            <option value="<?= e($code) ?>"><?= e($name) ?> only</option>
                        <?php endforeach; ?>
                    </select>
                </label>
            </div>
            <p class="flash flash-error" data-too-large hidden role="alert">That file is larger than the <?= e(human_size(max_upload_bytes())) ?> upload limit.</p>
            <p class="muted">MP4 or WebM video, JPG, PNG or WebP images, MP3, M4A, WAV or OGG audio. Up to <?= e(human_size(max_upload_bytes())) ?> per file.</p>
            <div class="actions"><button class="btn">Upload</button></div>
        </form>
    </section>

    <section class="card stack" id="quiz">
        <div class="page-head">
            <h2>Quiz</h2>
            <a class="btn" href="/admin/exhibits/<?= (int) $exhibit['id'] ?>/questions/new">Add question</a>
        </div>
        <?php if (!$questions): ?>
            <p class="muted">No questions yet. Visitors see a quiz button on this exhibit once it has at least one question.</p>
        <?php else: ?>
            <ol class="question-list">
                <?php foreach ($questions as $question): ?>
                    <li>
                        <a href="/admin/exhibits/<?= (int) $exhibit['id'] ?>/questions/<?= (int) $question['id'] ?>"><?= e($question['prompt'] ?: 'Untitled question') ?></a>
                        <span class="muted">
                            <?= e(QUIZ_TYPES[$question['type']]) ?> · <?= count($question['options']) ?> answers · <?= (int) $question['points'] ?> points
                        </span>
                    </li>
                <?php endforeach; ?>
            </ol>
        <?php endif; ?>
    </section>

    <section class="card qr-single">
        <div>
            <h2>QR code</h2>
            <p class="muted">Code <code><?= e($exhibit['code']) ?></code> opens</p>
            <p><code><?= e(public_base_url($museum) . '/e/' . $exhibit['code']) ?></code></p>
            <p><a href="/admin/qr">Print all QR codes</a></p>
        </div>
        <canvas class="qr" data-qr="<?= e(public_base_url($museum) . '/e/' . $exhibit['code']) ?>" width="660" height="660"
                aria-label="QR code for this exhibit"></canvas>
    </section>

    <form method="post" action="/admin/exhibits/<?= (int) $exhibit['id'] ?>/delete" class="danger-zone"
          data-confirm="Delete this exhibit and all of its media? This cannot be undone.">
        <?= csrf_field() ?>
        <button class="link danger">Delete this exhibit</button>
    </form>
<?php endif; ?>
