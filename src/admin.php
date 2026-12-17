<?php
declare(strict_types=1);

// Admin: sign-in, exhibits, media, quizzes, QR codes, museum settings.

require_once __DIR__ . '/quiz.php';
require_once __DIR__ . '/ai.php';

// Uploads are accepted by detected content type, never by file extension.
const MEDIA_TYPES = [
    'video/mp4'       => ['video', 'mp4'],
    'video/webm'      => ['video', 'webm'],
    'image/jpeg'      => ['image', 'jpg'],
    'image/png'       => ['image', 'png'],
    'image/webp'      => ['image', 'webp'],
    'audio/mpeg'      => ['audio', 'mp3'],
    'audio/mp4'       => ['audio', 'm4a'],
    'audio/x-m4a'     => ['audio', 'm4a'],
    'audio/wav'       => ['audio', 'wav'],
    'audio/x-wav'     => ['audio', 'wav'],
    'audio/ogg'       => ['audio', 'ogg'],
];

const CODE_ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789'; // no 0/O, 1/I/L
const CODE_LENGTH = 6;

// ------------------------------------------------------------- sign-in ---

function admin_login_form(): void
{
    if (current_user()) {
        redirect('/admin');
    }
    render('admin/login', ['email' => ''], 'admin/layout_bare');
}

function admin_login(): void
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if (login_blocked($ip)) {
        flash('Too many failed sign-in attempts. Try again in ' . LOGIN_WINDOW_MINUTES . ' minutes.', 'error');
        render('admin/login', ['email' => $email], 'admin/layout_bare');
        return;
    }

    $user = q('SELECT id, password_hash FROM users WHERE email = ?', [$email])->fetch();
    if (!$user || !password_verify($password, $user['password_hash'])) {
        q('INSERT INTO login_attempts (ip) VALUES (?)', [$ip]);
        flash('Email or password is incorrect.', 'error');
        render('admin/login', ['email' => $email], 'admin/layout_bare');
        return;
    }

    q('DELETE FROM login_attempts WHERE ip = ? OR attempted_at < (NOW() - INTERVAL 1 DAY)', [$ip]);
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
    unset($_SESSION['csrf']);
    redirect('/admin');
}

function admin_logout(): void
{
    $_SESSION = [];
    session_destroy();
    redirect('/admin/login');
}

// ------------------------------------------------------------- account ---

const PASSWORD_MIN_LENGTH = 10;

function admin_account(): void
{
    render('admin/account', ['museum' => current_museum(), 'user' => current_user(), 'nav' => 'account']);
}

function admin_account_save(): void
{
    $user = require_login();
    $current = (string) ($_POST['current_password'] ?? '');
    $new = (string) ($_POST['new_password'] ?? '');
    $confirm = (string) ($_POST['confirm_password'] ?? '');

    $hash = (string) q('SELECT password_hash FROM users WHERE id = ?', [$user['id']])->fetchColumn();
    $error = match (true) {
        !password_verify($current, $hash)       => 'Your current password is incorrect.',
        strlen($new) < PASSWORD_MIN_LENGTH      => 'The new password must be at least ' . PASSWORD_MIN_LENGTH . ' characters.',
        $new !== $confirm                       => 'The new password and its confirmation do not match.',
        $new === $current                       => 'The new password must be different from the current one.',
        default                                 => null,
    };
    if ($error !== null) {
        flash($error, 'error');
        redirect('/admin/account');
    }

    q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $user['id']]);
    session_regenerate_id(true);
    flash('Password changed.');
    redirect('/admin/account');
}

// ------------------------------------------------------------ exhibits ---

function find_exhibit(int $id): array
{
    $museum = current_museum();
    $exhibit = q('SELECT * FROM exhibits WHERE id = ? AND museum_id = ?', [$id, $museum['id']])->fetch();
    if (!$exhibit) {
        not_found();
    }
    return $exhibit;
}

function exhibit_translations(int $exhibitId): array
{
    $rows = q('SELECT language, title, description, knowledge, more_info, suggestions FROM exhibit_translations WHERE exhibit_id = ?', [$exhibitId])->fetchAll();
    $byLanguage = [];
    foreach ($rows as $row) {
        $byLanguage[$row['language']] = $row;
    }
    return $byLanguage;
}

function new_exhibit_code(): string
{
    $max = strlen(CODE_ALPHABET) - 1;
    do {
        $code = '';
        for ($i = 0; $i < CODE_LENGTH; $i++) {
            $code .= CODE_ALPHABET[random_int(0, $max)];
        }
        $taken = q('SELECT 1 FROM exhibits WHERE code = ?', [$code])->fetchColumn();
    } while ($taken);
    return $code;
}

function admin_exhibits(): void
{
    $museum = current_museum();
    $exhibits = q(
        'SELECT e.*, t.title,
                (SELECT COUNT(*) FROM media_assets m WHERE m.exhibit_id = e.id) AS media_count
           FROM exhibits e
           LEFT JOIN exhibit_translations t ON t.exhibit_id = e.id AND t.language = ?
          WHERE e.museum_id = ?
          ORDER BY e.sort_order, e.id',
        [$museum['default_language'], $museum['id']]
    )->fetchAll();
    render('admin/exhibits', ['museum' => $museum, 'exhibits' => $exhibits, 'nav' => 'exhibits']);
}

function admin_exhibit_new(): void
{
    $museum = current_museum();
    render('admin/exhibit_form', [
        'museum'       => $museum,
        'languages'    => museum_languages($museum),
        'exhibit'      => ['id' => null, 'code' => '', 'location' => '', 'sort_order' => 0, 'status' => 'draft'],
        'translations' => [],
        'media'        => [],
        'questions'    => [],
        'canNarrate'   => false,
        'nav'          => 'exhibits',
    ]);
}

function admin_exhibit_edit(string $id): void
{
    $museum = current_museum();
    $exhibit = find_exhibit((int) $id);
    render('admin/exhibit_form', [
        'museum'       => $museum,
        'languages'    => museum_languages($museum),
        'exhibit'      => $exhibit,
        'translations' => exhibit_translations((int) $exhibit['id']),
        'media'        => q('SELECT * FROM media_assets WHERE exhibit_id = ? ORDER BY sort_order, id', [$exhibit['id']])->fetchAll(),
        'questions'    => quiz_questions((int) $exhibit['id'], $museum['default_language'], $museum['default_language']),
        'canNarrate'   => ai_provider(settings((int) $museum['id']), 'speech') !== '',
        'nav'          => 'exhibits',
    ]);
}

/** Create (no id) or update an exhibit and its translations. */
function admin_exhibit_save(?string $id = null): void
{
    $museum = current_museum();
    $languages = museum_languages($museum);
    $exhibit = $id !== null ? find_exhibit((int) $id) : null;

    $location = mb_substr(trim((string) ($_POST['location'] ?? '')), 0, 190);
    $sortOrder = (int) ($_POST['sort_order'] ?? 0);
    $status = ($_POST['status'] ?? '') === 'published' ? 'published' : 'draft';
    $titles = (array) ($_POST['title'] ?? []);
    $descriptions = (array) ($_POST['description'] ?? []);
    $knowledge = (array) ($_POST['knowledge'] ?? []);
    $moreInfo = (array) ($_POST['more_info'] ?? []);
    $suggestions = (array) ($_POST['suggestions'] ?? []);

    $defaultTitle = trim((string) ($titles[$museum['default_language']] ?? ''));
    if ($defaultTitle === '') {
        flash('A title in ' . $languages[$museum['default_language']] . ' is required.', 'error');
        redirect($exhibit ? '/admin/exhibits/' . $exhibit['id'] : '/admin/exhibits/new');
    }

    $pdo = db();
    $pdo->beginTransaction();
    if ($exhibit) {
        $exhibitId = (int) $exhibit['id'];
        q('UPDATE exhibits SET location = ?, sort_order = ?, status = ? WHERE id = ?', [$location, $sortOrder, $status, $exhibitId]);
    } else {
        q(
            'INSERT INTO exhibits (museum_id, code, location, sort_order, status) VALUES (?, ?, ?, ?, ?)',
            [$museum['id'], new_exhibit_code(), $location, $sortOrder, $status]
        );
        $exhibitId = (int) $pdo->lastInsertId();
    }
    foreach ($languages as $code => $name) {
        q(
            'INSERT INTO exhibit_translations (exhibit_id, language, title, description, knowledge, more_info, suggestions) VALUES (?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE title = VALUES(title), description = VALUES(description), knowledge = VALUES(knowledge),
                                     more_info = VALUES(more_info), suggestions = VALUES(suggestions)',
            [
                $exhibitId,
                $code,
                mb_substr(trim((string) ($titles[$code] ?? '')), 0, 190),
                trim((string) ($descriptions[$code] ?? '')),
                mb_substr(trim((string) ($knowledge[$code] ?? '')), 0, 8000),
                mb_substr(trim((string) ($moreInfo[$code] ?? '')), 0, 8000),
                mb_substr(trim((string) ($suggestions[$code] ?? '')), 0, 1000),
            ]
        );
    }
    $pdo->commit();

    flash($exhibit ? 'Exhibit saved.' : 'Exhibit created. You can now add media.');
    redirect('/admin/exhibits/' . $exhibitId);
}

function admin_exhibit_delete(string $id): void
{
    $exhibit = find_exhibit((int) $id);
    $files = q('SELECT file_path FROM media_assets WHERE exhibit_id = ?', [$exhibit['id']])->fetchAll(PDO::FETCH_COLUMN);
    q('DELETE FROM exhibits WHERE id = ?', [$exhibit['id']]);
    foreach ($files as $path) {
        @unlink(media_dir() . '/' . $path);
    }
    @rmdir(media_dir() . '/' . $exhibit['museum_id'] . '/' . $exhibit['id']);
    flash('Exhibit deleted.');
    redirect('/admin');
}

// --------------------------------------------------------------- media ---

function upload_error_message(int $code): string
{
    return match ($code) {
        UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'That file is larger than the ' . human_size(max_upload_bytes()) . ' upload limit.',
        UPLOAD_ERR_PARTIAL => 'The upload was interrupted. Please try again.',
        UPLOAD_ERR_NO_FILE => 'Choose a file to upload.',
        default => 'The server could not store the upload (error ' . $code . ').',
    };
}

function admin_media_upload(string $id): void
{
    $museum = current_museum();
    $exhibit = find_exhibit((int) $id);
    $back = '/admin/exhibits/' . $exhibit['id'] . '#media';

    $file = $_FILES['file'] ?? null;
    if (!is_array($file) || is_array($file['error'])) {
        flash('Choose a file to upload.', 'error');
        redirect($back);
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        flash(upload_error_message((int) $file['error']), 'error');
        redirect($back);
    }

    $mime = (string) (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!isset(MEDIA_TYPES[$mime])) {
        flash('That file type (' . $mime . ') is not supported. Use MP4 or WebM video, JPG, PNG or WebP images, or MP3, M4A, WAV or OGG audio.', 'error');
        redirect($back);
    }
    [$type, $extension] = MEDIA_TYPES[$mime];

    $language = (string) ($_POST['language'] ?? '');
    $language = isset(museum_languages($museum)[$language]) ? $language : null;
    $caption = mb_substr(trim((string) ($_POST['caption'] ?? '')), 0, 255);

    $relativeDir = $exhibit['museum_id'] . '/' . $exhibit['id'];
    $dir = media_dir() . '/' . $relativeDir;
    if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
        flash('The media folder is not writable. Check permissions on ' . media_dir() . '.', 'error');
        redirect($back);
    }
    $name = bin2hex(random_bytes(12)) . '.' . $extension;
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
        flash('The server could not store the upload.', 'error');
        redirect($back);
    }
    chmod($dir . '/' . $name, 0644);

    q(
        'INSERT INTO media_assets (exhibit_id, type, language, caption, file_path, mime, size_bytes) VALUES (?, ?, ?, ?, ?, ?, ?)',
        [$exhibit['id'], $type, $language, $caption, $relativeDir . '/' . $name, $mime, (int) $file['size']]
    );
    flash(ucfirst($type) . ' uploaded.');
    redirect($back);
}

function admin_media_delete(string $id, string $mediaId): void
{
    $exhibit = find_exhibit((int) $id);
    $asset = q('SELECT * FROM media_assets WHERE id = ? AND exhibit_id = ?', [(int) $mediaId, $exhibit['id']])->fetch();
    if (!$asset) {
        not_found();
    }
    q('DELETE FROM media_assets WHERE id = ?', [$asset['id']]);
    @unlink(media_dir() . '/' . $asset['file_path']);
    flash('Media removed.');
    redirect('/admin/exhibits/' . $exhibit['id'] . '#media');
}

// ---------------------------------------------------------------- quiz ---

/** One question with every language's text, for the edit form. */
function admin_question_data(int $questionId, int $exhibitId): ?array
{
    $question = q('SELECT * FROM quiz_questions WHERE id = ? AND exhibit_id = ?', [$questionId, $exhibitId])->fetch();
    if (!$question) {
        return null;
    }
    $question['prompts'] = q('SELECT language, prompt FROM quiz_question_translations WHERE question_id = ?', [$questionId])->fetchAll(PDO::FETCH_KEY_PAIR);
    $question['options'] = [];
    foreach (q('SELECT id, is_correct FROM quiz_options WHERE question_id = ? ORDER BY sort_order, id', [$questionId]) as $option) {
        $question['options'][] = [
            'correct' => (bool) $option['is_correct'],
            'labels'  => q('SELECT language, label FROM quiz_option_translations WHERE option_id = ?', [$option['id']])->fetchAll(PDO::FETCH_KEY_PAIR),
        ];
    }
    return $question;
}

function admin_question_form(string $id, ?string $questionId = null): void
{
    $museum = current_museum();
    $exhibit = find_exhibit((int) $id);
    if ($questionId !== null) {
        $question = admin_question_data((int) $questionId, (int) $exhibit['id']) ?? not_found();
    } else {
        $next = (int) q('SELECT COALESCE(MAX(sort_order), 0) + 1 FROM quiz_questions WHERE exhibit_id = ?', [$exhibit['id']])->fetchColumn();
        $question = ['id' => null, 'type' => 'single', 'points' => 10, 'sort_order' => $next, 'prompts' => [], 'options' => []];
    }
    // After a validation error, show what the admin typed, not the saved state.
    if (isset($_SESSION['question_draft'])) {
        $draft = $_SESSION['question_draft'];
        unset($_SESSION['question_draft']);
        $correctRows = array_map('intval', (array) ($draft['correct'] ?? []));
        $question['type'] = isset(QUIZ_TYPES[$draft['type'] ?? '']) ? $draft['type'] : 'single';
        $question['points'] = (int) ($draft['points'] ?? 10);
        $question['sort_order'] = (int) ($draft['sort_order'] ?? 0);
        $question['prompts'] = array_map('strval', (array) ($draft['prompt'] ?? []));
        $question['options'] = [];
        for ($row = 0; $row < QUIZ_MAX_OPTIONS; $row++) {
            $question['options'][] = [
                'correct' => in_array($row, $correctRows, true),
                'labels'  => array_map('strval', (array) ($draft['label'][$row] ?? [])),
            ];
        }
    }
    render('admin/question_form', [
        'museum'    => $museum,
        'languages' => museum_languages($museum),
        'exhibit'   => $exhibit,
        'exhibitTitle' => exhibit_translations((int) $exhibit['id'])[$museum['default_language']]['title'] ?? '',
        'question'  => $question,
        'nav'       => 'exhibits',
    ]);
}

function admin_question_save(string $id, ?string $questionId = null): void
{
    $museum = current_museum();
    $languages = museum_languages($museum);
    $default = $museum['default_language'];
    $exhibit = find_exhibit((int) $id);
    if ($questionId !== null && !admin_question_data((int) $questionId, (int) $exhibit['id'])) {
        not_found();
    }
    $formUrl = '/admin/exhibits/' . $exhibit['id'] . '/questions/' . ($questionId ?? 'new');

    $type = isset(QUIZ_TYPES[$_POST['type'] ?? '']) ? $_POST['type'] : 'single';
    $prompts = [];
    foreach ($languages as $code => $name) {
        $prompts[$code] = trim((string) ($_POST['prompt'][$code] ?? ''));
    }

    // Option rows left empty in the default language are ignored.
    $options = [];
    $correctRows = array_map('intval', (array) ($_POST['correct'] ?? []));
    for ($row = 0; $row < QUIZ_MAX_OPTIONS; $row++) {
        $labels = [];
        foreach ($languages as $code => $name) {
            $labels[$code] = mb_substr(trim((string) ($_POST['label'][$row][$code] ?? '')), 0, 255);
        }
        if ($labels[$default] !== '') {
            $options[] = ['correct' => in_array($row, $correctRows, true), 'labels' => $labels];
        }
    }
    $correctCount = count(array_filter($options, fn ($option) => $option['correct']));

    $error = match (true) {
        $prompts[$default] === ''                  => 'Write the question in ' . $languages[$default] . '.',
        count($options) < 2                        => 'Add at least two answers in ' . $languages[$default] . '.',
        $correctCount === 0                        => 'Mark at least one answer as correct.',
        $type === 'single' && $correctCount !== 1  => 'A question with one correct answer needs exactly one answer marked correct. Choose "Several correct answers" to mark more.',
        default                                    => null,
    };
    if ($error !== null) {
        flash($error, 'error');
        $_SESSION['question_draft'] = $_POST;
        redirect($formUrl);
    }

    quiz_save_question((int) $exhibit['id'], $questionId !== null ? (int) $questionId : null, [
        'type'       => $type,
        'points'     => max(0, min(1000, (int) ($_POST['points'] ?? 10))),
        'sort_order' => (int) ($_POST['sort_order'] ?? 0),
        'prompts'    => $prompts,
        'options'    => $options,
    ]);
    flash('Question saved.');
    redirect('/admin/exhibits/' . $exhibit['id'] . '#quiz');
}

function admin_question_delete(string $id, string $questionId): void
{
    $exhibit = find_exhibit((int) $id);
    q('DELETE FROM quiz_questions WHERE id = ? AND exhibit_id = ?', [(int) $questionId, $exhibit['id']]);
    flash('Question deleted.');
    redirect('/admin/exhibits/' . $exhibit['id'] . '#quiz');
}

// ------------------------------------------------------------ QR codes ---

/** Address visitors' devices use to reach the tour; falls back to this host. */
function public_base_url(array $museum): string
{
    $url = rtrim($museum['public_url'], '/');
    if ($url !== '') {
        return $url;
    }
    return (is_https() ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
}

function admin_qr(): void
{
    $museum = current_museum();
    $exhibits = q(
        'SELECT e.id, e.code, e.location, e.status, t.title
           FROM exhibits e
           LEFT JOIN exhibit_translations t ON t.exhibit_id = e.id AND t.language = ?
          WHERE e.museum_id = ?
          ORDER BY e.sort_order, e.id',
        [$museum['default_language'], $museum['id']]
    )->fetchAll();
    render('admin/qr', [
        'museum'   => $museum,
        'exhibits' => $exhibits,
        'baseUrl'  => public_base_url($museum),
        'nav'      => 'qr',
    ]);
}

// ------------------------------------------------------------ settings ---

function admin_settings(): void
{
    $museum = current_museum();
    render('admin/settings', [
        'museum'  => $museum,
        's'       => settings((int) $museum['id']),
        'brand'   => brand($museum),
        'languages' => museum_languages($museum),
        'known'   => config('languages', ['en' => 'English']),
        'enabled' => museum_languages($museum),
        'nav'     => 'settings',
    ]);
}

function admin_settings_save(): void
{
    $museum = current_museum();
    $known = config('languages', ['en' => 'English']);

    $name = mb_substr(trim((string) ($_POST['name'] ?? '')), 0, 190);
    $publicUrl = rtrim(trim((string) ($_POST['public_url'] ?? '')), '/');
    $default = (string) ($_POST['default_language'] ?? '');
    $enabled = array_values(array_intersect(array_keys($known), (array) ($_POST['languages'] ?? [])));

    if ($name === '') {
        flash('The museum needs a name.', 'error');
        redirect('/admin/settings');
    }
    if ($publicUrl !== '' && !preg_match('#^https?://[^\s/]+(/\S*)?$#i', $publicUrl)) {
        flash('The tour address must start with http:// or https://', 'error');
        redirect('/admin/settings');
    }
    if (!isset($known[$default])) {
        $default = $museum['default_language'];
    }
    if (!in_array($default, $enabled, true)) {
        array_unshift($enabled, $default);
    }

    $showList = !empty($_POST['show_exhibit_list']) ? 1 : 0;
    $scoreDisplay = ($_POST['score_display'] ?? '') === 'quiz_end' ? 'quiz_end' : 'always';

    q(
        'UPDATE museums SET name = ?, public_url = ?, default_language = ?, languages = ?, show_exhibit_list = ?, score_display = ? WHERE id = ?',
        [$name, $publicUrl, $default, implode(',', $enabled), $showList, $scoreDisplay, $museum['id']]
    );
    $brandingError = save_branding(q('SELECT * FROM museums WHERE id = ?', [$museum['id']])->fetch());
    if ($brandingError !== null) {
        flash('The other settings were saved, but an image was not: ' . $brandingError, 'error');
        redirect('/admin/settings');
    }
    flash('Settings saved.');
    redirect('/admin/settings');
}
