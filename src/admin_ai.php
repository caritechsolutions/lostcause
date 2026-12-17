<?php
declare(strict_types=1);

// Admin > AI: provider keys, which provider does which job, the guide's
// behaviour, connection tests, and narration generation.

require_once __DIR__ . '/ai.php';

const AI_JOBS = ['chat', 'speech', 'transcribe'];

function mask_key(string $key): string
{
    return $key === '' ? '' : str_repeat('•', 8) . substr($key, -4);
}

function admin_ai(): void
{
    $museum = current_museum();
    render('admin/ai', [
        'museum'    => $museum,
        's'         => settings((int) $museum['id']),
        'languages' => museum_languages($museum),
        'nav'       => 'ai',
    ]);
}

function admin_ai_save(): void
{
    $museum = current_museum();
    $s = settings((int) $museum['id']);
    $save = [];

    // An empty key field keeps the saved key; ticking "remove" clears it.
    foreach (array_keys(AI_PROVIDERS) as $provider) {
        $typed = trim((string) ($_POST[$provider . '_key'] ?? ''));
        if (!empty($_POST[$provider . '_key_remove'])) {
            $save[$provider . '_key'] = '';
        } elseif ($typed !== '') {
            $save[$provider . '_key'] = $typed;
        }
    }
    $customUrl = rtrim(trim((string) ($_POST['custom_url'] ?? '')), '/');
    if ($customUrl !== '' && !preg_match('#^https?://\S+$#i', $customUrl)) {
        flash('The custom endpoint address must start with http:// or https://', 'error');
        redirect('/admin/ai');
    }
    $save['custom_url'] = $customUrl;

    foreach (AI_JOBS as $job) {
        $provider = (string) ($_POST[$job . '_provider'] ?? '');
        $valid = isset(AI_PROVIDERS[$provider]) && in_array($job, AI_PROVIDERS[$provider]['jobs'], true);
        $save[$job . '_provider'] = $valid ? $provider : '';
        $save[$job . '_model'] = mb_substr(trim((string) ($_POST[$job . '_model'] ?? '')), 0, 120);
    }
    $save['speech_voice'] = mb_substr(trim((string) ($_POST['speech_voice'] ?? '')), 0, 120);
    foreach (array_keys(museum_languages($museum)) as $language) {
        $save['speech_voice_' . $language] = mb_substr(trim((string) ($_POST['speech_voice_' . $language] ?? '')), 0, 120);
    }

    $save['guide_enabled'] = !empty($_POST['guide_enabled']) ? '1' : '0';
    $save['guide_speak'] = !empty($_POST['guide_speak']) ? '1' : '0';
    $save['guide_hourly_limit'] = (string) max(1, min(500, (int) ($_POST['guide_hourly_limit'] ?? GUIDE_DEFAULT_HOURLY_LIMIT)));
    $save['guide_notes'] = mb_substr(trim((string) ($_POST['guide_notes'] ?? '')), 0, 4000);
    foreach (array_keys(museum_languages($museum)) as $language) {
        $save['guide_suggestions_' . $language] = mb_substr(trim((string) ($_POST['guide_suggestions'][$language] ?? '')), 0, 1000);
    }

    settings_save((int) $museum['id'], $save);
    flash('AI settings saved.');
    redirect('/admin/ai');
}

/** GET /admin/ai/options: model or voice lists for the pick-lists. */
function admin_ai_options(): void
{
    $museum = current_museum();
    $s = settings((int) $museum['id']);
    $provider = (string) ($_GET['provider'] ?? '');
    $job = (string) ($_GET['job'] ?? '');
    try {
        if (($_GET['kind'] ?? '') === 'voices') {
            $options = [];
            foreach (ai_voices($s) as $id => $name) {
                $options[] = ['value' => $id, 'label' => $name];
            }
        } else {
            if (!isset(AI_PROVIDERS[$provider]) || !in_array($job, AI_JOBS, true)) {
                json_out(['ok' => false, 'error' => 'Choose a provider first.'], 400);
            }
            $options = array_map(fn ($id) => ['value' => $id, 'label' => $id], ai_models($s, $provider, $job));
        }
    } catch (AiException $error) {
        json_out(['ok' => false, 'error' => $error->getMessage()], 502);
    }
    json_out(['ok' => true, 'options' => $options]);
}

/** POST /admin/ai/test: one real call to the provider saved for a job. */
function admin_ai_test(): void
{
    $museum = current_museum();
    $s = settings((int) $museum['id']);
    $job = (string) ($_POST['job'] ?? '');
    $sample = 'Welcome to ' . $museum['name'] . '. This is a test of the guide voice.';
    try {
        if ($job === 'chat') {
            $answer = ai_chat($s, 'You are testing a connection. Reply with one short friendly sentence.', [
                ['role' => 'user', 'content' => 'Say hello to the museum team.'],
            ]);
            json_out(['ok' => true, 'message' => 'Answer received: ' . $answer]);
        }
        if ($job === 'speech') {
            $audio = ai_speak($s, $sample, $museum['default_language']);
            json_out(['ok' => true, 'message' => 'Voice received (' . human_size(strlen($audio)) . '). Playing it now.', 'audio' => base64_encode($audio)]);
        }
        if ($job === 'transcribe') {
            if (ai_provider($s, 'speech') === '') {
                json_out(['ok' => false, 'error' => 'This test speaks a sentence and then listens to it, so set up a voice provider first.']);
            }
            $file = tempnam(sys_get_temp_dir(), 'lc');
            file_put_contents($file, ai_speak($s, $sample, $museum['default_language']));
            try {
                $heard = ai_transcribe($s, $file, 'audio/mpeg', $museum['default_language']);
            } finally {
                @unlink($file);
            }
            json_out(['ok' => true, 'message' => 'Heard: ' . ($heard !== '' ? $heard : '(nothing)')]);
        }
    } catch (AiException $error) {
        json_out(['ok' => false, 'error' => $error->getMessage()]);
    }
    json_out(['ok' => false, 'error' => 'Unknown test.'], 400);
}

/**
 * Speaks an exhibit's title and description in one language and saves the
 * audio as that exhibit's narration, replacing any earlier generated one.
 * Throws AiException when there is nothing to narrate or the provider fails.
 */
function generate_narration(array $museum, array $exhibit, string $language): void
{
    $translation = exhibit_translations((int) $exhibit['id'])[$language] ?? null;
    $title = trim((string) ($translation['title'] ?? ''));
    $description = trim((string) ($translation['description'] ?? ''));
    if ($description === '') {
        throw new AiException('There is no description in that language to narrate. Write and save it first.');
    }

    $audio = ai_speak(settings((int) $museum['id']), ($title !== '' ? $title . ".\n\n" : '') . $description, $language);

    $relativeDir = $exhibit['museum_id'] . '/' . $exhibit['id'];
    $dir = media_dir() . '/' . $relativeDir;
    if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
        throw new AiException('The media folder is not writable. Check permissions on ' . media_dir() . '.');
    }
    $name = bin2hex(random_bytes(12)) . '.mp3';
    if (file_put_contents($dir . '/' . $name, $audio) === false) {
        throw new AiException('The media folder is not writable. Check permissions on ' . media_dir() . '.');
    }
    chmod($dir . '/' . $name, 0644);

    // A new narration replaces the previous generated one for this language.
    $old = q("SELECT id, file_path FROM media_assets WHERE exhibit_id = ? AND language = ? AND source = 'tts'", [$exhibit['id'], $language])->fetchAll();
    foreach ($old as $asset) {
        q('DELETE FROM media_assets WHERE id = ?', [$asset['id']]);
        @unlink(media_dir() . '/' . $asset['file_path']);
    }
    $previous = ui_language();
    ui_language($language);
    $caption = t('narration');
    ui_language($previous);
    q(
        "INSERT INTO media_assets (exhibit_id, type, language, caption, file_path, mime, size_bytes, sort_order, source)
         VALUES (?, 'audio', ?, ?, ?, 'audio/mpeg', ?, -1, 'tts')",
        [$exhibit['id'], $language, $caption, $relativeDir . '/' . $name, strlen($audio)]
    );
}

/** POST /admin/exhibits/{id}/narration: speak the exhibit text in one language. */
function admin_narration(string $id): void
{
    $museum = current_museum();
    $exhibit = find_exhibit((int) $id);
    $back = '/admin/exhibits/' . $exhibit['id'] . '#media';
    $languages = museum_languages($museum);
    $language = (string) ($_POST['language'] ?? '');
    if (!isset($languages[$language])) {
        redirect($back);
    }
    try {
        generate_narration($museum, $exhibit, $language);
    } catch (AiException $error) {
        flash($languages[$language] . ' narration was not generated. ' . $error->getMessage(), 'error');
        redirect($back);
    }
    flash($languages[$language] . ' narration generated.');
    redirect($back);
}
