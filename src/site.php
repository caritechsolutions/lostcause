<?php
declare(strict_types=1);

// Visitor-facing tour: welcome, tour hub, scanner, exhibit pages and quizzes.

require_once __DIR__ . '/i18n.php';
require_once __DIR__ . '/quiz.php';
require_once __DIR__ . '/guide.php';

const VISITOR_COOKIE = 'visitor';
const VISITOR_LIFETIME = 43200; // 12 hours: one museum visit

function site_museum(): ?array
{
    return q('SELECT * FROM museums ORDER BY id LIMIT 1')->fetch() ?: null;
}

function site_cookie(string $name, string $value, int $lifetime): void
{
    setcookie($name, $value, [
        'expires'  => time() + $lifetime,
        'path'     => '/',
        'secure'   => is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

/** Visitor's language: ?lang=, then cookie, then the museum default. */
function visitor_language(array $museum): string
{
    $languages = museum_languages($museum);
    $asked = (string) ($_GET['lang'] ?? '');
    if (isset($languages[$asked])) {
        site_cookie('lang', $asked, 86400 * 30);
        return $asked;
    }
    $saved = (string) ($_COOKIE['lang'] ?? '');
    return isset($languages[$saved]) ? $saved : $museum['default_language'];
}

/**
 * The anonymous visitor behind this request. With $create, a first-time
 * visitor gets a random token in a cookie; only its hash is stored.
 */
function visitor(array $museum, bool $create = true): ?array
{
    static $visitor = false;
    if ($visitor !== false && ($visitor !== null || !$create)) {
        return $visitor;
    }
    $visitor = null;
    $token = (string) ($_COOKIE[VISITOR_COOKIE] ?? '');
    if (preg_match('/^[a-f0-9]{48}$/', $token)) {
        $visitor = q(
            'SELECT * FROM visitors WHERE token_hash = ? AND museum_id = ? AND created_at > (NOW() - INTERVAL ' . VISITOR_LIFETIME . ' SECOND)',
            [hash('sha256', $token), $museum['id']]
        )->fetch() ?: null;
    }
    if ($visitor === null && $create) {
        $token = bin2hex(random_bytes(24));
        q('INSERT INTO visitors (museum_id, token_hash, language) VALUES (?, ?, ?)', [$museum['id'], hash('sha256', $token), ui_language()]);
        $visitor = q('SELECT * FROM visitors WHERE id = ?', [db()->lastInsertId()])->fetch();
        site_cookie(VISITOR_COOKIE, $token, VISITOR_LIFETIME);
        $_COOKIE[VISITOR_COOKIE] = $token;
    } elseif ($visitor !== null) {
        q('UPDATE visitors SET last_seen_at = NOW(), language = ? WHERE id = ?', [ui_language(), $visitor['id']]);
    }
    return $visitor;
}

/** Form token tied to the visitor cookie, so another site cannot post answers. */
function visitor_form_token(): string
{
    return hash_hmac('sha256', 'quiz-answer', (string) ($_COOKIE[VISITOR_COOKIE] ?? ''));
}

function visitor_score(?array $visitor): int
{
    if ($visitor === null) {
        return 0;
    }
    return (int) q('SELECT COALESCE(SUM(points_awarded), 0) FROM visitor_answers WHERE visitor_id = ?', [$visitor['id']])->fetchColumn();
}

/** Renders a visitor page with the values every page's header needs. */
function site_render(string $view, array $museum, array $data = [], ?array $visitor = null): void
{
    render('site/' . $view, $data + [
        'museum'      => $museum,
        'languages'   => museum_languages($museum),
        'language'    => ui_language(),
        'title'       => $museum['name'],
        'showScore'   => $museum['score_display'] === 'always' && $visitor !== null,
        'score'       => visitor_score($visitor),
        'showLangs'   => false,
    ], 'site/layout');
}

function site_not_found(array $museum): never
{
    http_response_code(404);
    site_render('message', $museum, ['heading' => t('not_found_title'), 'message' => t('not_found_text'), 'backToTour' => true]);
    exit;
}

/** Museum and language for a visitor request; every handler starts here. */
function site_boot(): array
{
    $museum = site_museum();
    if ($museum === null) {
        http_response_code(503);
        exit('No museum has been set up yet.');
    }
    ui_language(visitor_language($museum));
    return $museum;
}

function published_exhibits(array $museum, string $language): array
{
    return q(
        "SELECT e.id, e.code, e.location,
                COALESCE(NULLIF(t.title, ''), d.title, '') AS title
           FROM exhibits e
           LEFT JOIN exhibit_translations t ON t.exhibit_id = e.id AND t.language = ?
           LEFT JOIN exhibit_translations d ON d.exhibit_id = e.id AND d.language = ?
          WHERE e.museum_id = ? AND e.status = 'published'
          ORDER BY e.sort_order, e.id",
        [$language, $museum['default_language'], $museum['id']]
    )->fetchAll();
}

function find_published_exhibit(array $museum, string $code): array
{
    $exhibit = q(
        "SELECT * FROM exhibits WHERE code = ? AND museum_id = ? AND status = 'published'",
        [strtoupper($code), $museum['id']]
    )->fetch();
    if (!$exhibit) {
        site_not_found($museum);
    }
    return $exhibit;
}

/** Title and description in the visitor's language, falling back to the default. */
function exhibit_text(array $museum, array $exhibit): array
{
    $translations = exhibit_translations((int) $exhibit['id']);
    $fallback = $translations[$museum['default_language']] ?? ['title' => '', 'description' => '', 'knowledge' => ''];
    $text = $translations[ui_language()] ?? $fallback;
    foreach (['title', 'description', 'knowledge'] as $field) {
        if (trim((string) ($text[$field] ?? '')) === '') {
            $text[$field] = $fallback[$field];
        }
    }
    return $text;
}

// ----------------------------------------------------------------- pages ---

function site_home(): void
{
    $museum = site_boot();
    $visitor = visitor($museum, false);
    site_render('welcome', $museum, ['returning' => $visitor !== null, 'showLangs' => false], $visitor);
}

function site_tour(): void
{
    $museum = site_boot();
    $visitor = visitor($museum);
    $exhibits = published_exhibits($museum, ui_language());
    $visited = q('SELECT exhibit_id FROM visitor_visits WHERE visitor_id = ?', [$visitor['id']])->fetchAll(PDO::FETCH_COLUMN);
    $visited = array_map('intval', $visited);

    site_render('tour', $museum, [
        'exhibits'     => $exhibits,
        'visited'      => $visited,
        'visitedCount' => count(array_filter($exhibits, fn ($e) => in_array((int) $e['id'], $visited, true))),
        'showList'     => (bool) $museum['show_exhibit_list'],
        'codeError'    => isset($_GET['code_error']),
        'showLangs'    => true,
    ], $visitor);
}

/** The typed-code form on the tour page lands here. */
function site_go(): void
{
    $museum = site_boot();
    $code = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) ($_GET['code'] ?? '')));
    $found = $code !== '' && q(
        "SELECT 1 FROM exhibits WHERE code = ? AND museum_id = ? AND status = 'published'",
        [$code, $museum['id']]
    )->fetchColumn();
    redirect($found ? '/e/' . $code : '/tour?code_error=1#code');
}

function site_scan(): void
{
    $museum = site_boot();
    $visitor = visitor($museum);
    site_render('scan', $museum, ['title' => t('scan_title')], $visitor);
}

function site_exhibit(string $code): void
{
    $museum = site_boot();
    $exhibit = find_published_exhibit($museum, $code);
    $visitor = visitor($museum);
    q('INSERT IGNORE INTO visitor_visits (visitor_id, exhibit_id) VALUES (?, ?)', [$visitor['id'], $exhibit['id']]);

    $text = exhibit_text($museum, $exhibit);
    // Media tagged with a language shows only in that language; untagged
    // media shows in all of them.
    $media = q(
        'SELECT * FROM media_assets WHERE exhibit_id = ? AND (language IS NULL OR language = ?) ORDER BY sort_order, id',
        [$exhibit['id'], ui_language()]
    )->fetchAll();

    $questionCount = (int) q('SELECT COUNT(*) FROM quiz_questions WHERE exhibit_id = ?', [$exhibit['id']])->fetchColumn();
    $answeredCount = (int) q(
        'SELECT COUNT(*) FROM visitor_answers a JOIN quiz_questions qq ON qq.id = a.question_id WHERE a.visitor_id = ? AND qq.exhibit_id = ?',
        [$visitor['id'], $exhibit['id']]
    )->fetchColumn();

    site_render('exhibit', $museum, [
        'exhibit'   => $exhibit,
        'text'      => $text,
        'media'     => $media,
        'hasQuiz'   => $questionCount > 0,
        'quizDone'  => $questionCount > 0 && $answeredCount >= $questionCount,
        'guide'     => guide_available($museum),
        'guideMic'  => guide_can_listen($museum),
        'guideLog'  => guide_available($museum) ? guide_history($visitor, $exhibit) : [],
        'token'     => visitor_form_token(),
        'title'     => $text['title'],
        'showLangs' => true,
    ], $visitor);
}

// ------------------------------------------------------------------ quiz ---

function site_quiz(string $code): void
{
    $museum = site_boot();
    $exhibit = find_published_exhibit($museum, $code);
    $visitor = visitor($museum);
    $text = exhibit_text($museum, $exhibit);
    $questions = quiz_questions((int) $exhibit['id'], ui_language(), $museum['default_language']);
    if (!$questions) {
        redirect('/e/' . $exhibit['code']);
    }

    $answers = [];
    foreach (q(
        'SELECT a.* FROM visitor_answers a JOIN quiz_questions qq ON qq.id = a.question_id WHERE a.visitor_id = ? AND qq.exhibit_id = ?',
        [$visitor['id'], $exhibit['id']]
    ) as $row) {
        $answers[(int) $row['question_id']] = $row;
    }
    $remaining = array_values(array_filter($questions, fn ($question) => !isset($answers[$question['id']])));
    $common = ['exhibit' => $exhibit, 'text' => $text, 'title' => t('quiz') . ' · ' . $text['title'], 'total' => count($questions)];

    // Feedback on the question just answered.
    $answeredId = (int) ($_GET['answered'] ?? 0);
    if ($answeredId && isset($answers[$answeredId])) {
        $question = current(array_filter($questions, fn ($q) => $q['id'] === $answeredId));
        site_render('quiz_feedback', $museum, $common + [
            'question' => $question,
            'answer'   => $answers[$answeredId],
            'hasMore'  => count($remaining) > 0,
        ], $visitor);
        return;
    }

    if ($remaining) {
        site_render('quiz_question', $museum, $common + [
            'question' => $remaining[0],
            'number'   => count($questions) - count($remaining) + 1,
            'token'    => visitor_form_token(),
            'error'    => isset($_GET['pick']),
        ], $visitor);
        return;
    }

    site_render('quiz_summary', $museum, $common + [
        'correct'   => count(array_filter($answers, fn ($a) => (int) $a['is_correct'] === 1)),
        'points'    => array_sum(array_map(fn ($a) => (int) $a['points_awarded'], $answers)),
        'possible'  => array_sum(array_map(fn ($q) => $q['points'], $questions)),
        'tourScore' => visitor_score($visitor),
    ], $visitor);
}

function site_quiz_answer(string $code): void
{
    $museum = site_boot();
    $exhibit = find_published_exhibit($museum, $code);
    $visitor = visitor($museum, false);
    $back = '/e/' . $exhibit['code'] . '/quiz';

    if ($visitor === null || !hash_equals(visitor_form_token(), (string) ($_POST['token'] ?? ''))) {
        redirect($back);
    }

    $questionId = (int) ($_POST['question'] ?? 0);
    $question = current(array_filter(
        quiz_questions((int) $exhibit['id'], ui_language(), $museum['default_language']),
        fn ($q) => $q['id'] === $questionId
    ));
    if (!$question) {
        redirect($back);
    }

    $chosen = array_values(array_unique(array_map('intval', (array) ($_POST['option'] ?? []))));
    $valid = array_column($question['options'], 'id');
    if (!$chosen || array_diff($chosen, $valid) || ($question['type'] === 'single' && count($chosen) !== 1)) {
        redirect($back . '?pick=1');
    }

    // Marked here on the server: the answer is right only when the chosen
    // options are exactly the correct ones.
    $correct = array_column(array_filter($question['options'], fn ($o) => $o['is_correct']), 'id');
    sort($chosen);
    sort($correct);
    $isCorrect = $chosen === $correct;

    q(
        'INSERT IGNORE INTO visitor_answers (visitor_id, question_id, is_correct, points_awarded) VALUES (?, ?, ?, ?)',
        [$visitor['id'], $question['id'], $isCorrect ? 1 : 0, $isCorrect ? $question['points'] : 0]
    );
    redirect($back . '?answered=' . $question['id']);
}
