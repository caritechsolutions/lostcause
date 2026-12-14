<?php
$jobs = [
    'chat'       => ['Guide answers', 'Reads the exhibit text and answers the visitor\'s question.'],
    'speech'     => ['Voice', 'Reads narration and the guide\'s answers aloud.'],
    'transcribe' => ['Speech input', 'Turns a visitor\'s spoken question into text. Leave unset for typed questions only.'],
];
$speechProvider = $s['speech_provider'] ?? '';
?>
<div class="page-head"><h1>AI</h1></div>

<form method="post" action="/admin/ai" class="stack" id="ai-form">
    <?= csrf_field() ?>

    <section class="card stack">
        <h2>Provider keys</h2>
        <p class="muted">Paste the API key from each provider you want to use, then save. Keys are stored on this server and never shown again in full.</p>
        <?php foreach (AI_PROVIDERS as $id => $provider): $saved = $s[$id . '_key'] ?? ''; ?>
            <div class="key-row">
                <label><?= e($provider['name']) ?> API key
                    <input type="password" name="<?= e($id) ?>_key" autocomplete="off" spellcheck="false"
                           placeholder="<?= $saved !== '' ? e(mask_key($saved)) . ' (saved)' : 'Not set' ?>">
                </label>
                <?php if ($saved !== ''): ?>
                    <label class="check"><input type="checkbox" name="<?= e($id) ?>_key_remove" value="1"> Remove</label>
                <?php endif; ?>
            </div>
            <?php if ($id === 'custom'): ?>
                <label>Custom endpoint address
                    <input type="url" name="custom_url" value="<?= e($s['custom_url'] ?? '') ?>" placeholder="https://example.com/v1">
                    <span class="hint">Any service that speaks the OpenAI chat format. The address ends before /chat/completions. The key is optional for services that need none.</span>
                </label>
            <?php endif; ?>
        <?php endforeach; ?>
    </section>

    <?php foreach ($jobs as $job => [$title, $help]): $current = $s[$job . '_provider'] ?? ''; ?>
        <section class="card stack" data-job="<?= e($job) ?>">
            <h2><?= e($title) ?></h2>
            <p class="muted"><?= e($help) ?></p>
            <div class="row">
                <label>Provider
                    <select name="<?= e($job) ?>_provider" data-provider>
                        <option value="">None</option>
                        <?php foreach (AI_PROVIDERS as $id => $provider): if (!in_array($job, $provider['jobs'], true)) continue; ?>
                            <option value="<?= e($id) ?>" <?= $current === $id ? 'selected' : '' ?>><?= e($provider['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>Model
                    <input type="text" name="<?= e($job) ?>_model" value="<?= e($s[$job . '_model'] ?? '') ?>" list="models-<?= e($job) ?>" autocomplete="off" spellcheck="false"
                           placeholder="<?= $job === 'chat' ? 'Choose or type a model' : 'Leave empty for the provider default' ?>">
                    <datalist id="models-<?= e($job) ?>"></datalist>
                </label>
            </div>

            <?php if ($job === 'speech'): ?>
                <div class="row">
                    <label>Voice
                        <input type="text" name="speech_voice" value="<?= e($s['speech_voice'] ?? '') ?>" list="voices" autocomplete="off" spellcheck="false" placeholder="Voice ID">
                    </label>
                    <?php foreach ($languages as $code => $name): ?>
                        <label>Voice for <?= e($name) ?>
                            <input type="text" name="speech_voice_<?= e($code) ?>" value="<?= e($s['speech_voice_' . $code] ?? '') ?>" list="voices" autocomplete="off" spellcheck="false" placeholder="Same as above">
                        </label>
                    <?php endforeach; ?>
                    <datalist id="voices"></datalist>
                </div>
                <p class="hint">ElevenLabs: a voice ID from your account (use "Load voices"). OpenAI: a voice name such as alloy. A language with no voice of its own uses the main voice.</p>
            <?php endif; ?>

            <div class="actions">
                <button type="button" class="btn" data-load-models>Load models</button>
                <?php if ($job === 'speech'): ?><button type="button" class="btn" data-load-voices>Load voices</button><?php endif; ?>
                <button type="button" class="btn" data-test>Test</button>
            </div>
            <p class="muted" data-result role="status">Load and Test use the saved settings, so save first after changing a key or provider.</p>
        </section>
    <?php endforeach; ?>

    <section class="card stack">
        <h2>Visitor guide</h2>
        <label class="check">
            <input type="checkbox" name="guide_enabled" value="1" <?= ($s['guide_enabled'] ?? '0') === '1' ? 'checked' : '' ?>>
            Let visitors ask the guide questions on exhibit pages
        </label>
        <label class="check">
            <input type="checkbox" name="guide_speak" value="1" <?= ($s['guide_speak'] ?? '1') === '1' ? 'checked' : '' ?>>
            Read the guide's answers aloud (needs a voice provider). The answer is always shown as text too.
        </label>
        <label class="narrow-field">Questions allowed per visitor, per hour
            <input type="number" name="guide_hourly_limit" min="1" max="500" value="<?= (int) ($s['guide_hourly_limit'] ?? GUIDE_DEFAULT_HOURLY_LIMIT) ?>">
        </label>
        <label>General museum information for the guide
            <textarea name="guide_notes" rows="5" placeholder="Opening hours, where the café and toilets are, photography rules…"><?= e($s['guide_notes'] ?? '') ?></textarea>
            <span class="hint">The guide answers only from each exhibit's description, its "Guide knowledge", and this text. If the answer is not there, it says so.</span>
        </label>
    </section>

    <div class="actions"><button class="btn btn-primary">Save AI settings</button></div>
</form>
<audio id="ai-test-audio" hidden></audio>
