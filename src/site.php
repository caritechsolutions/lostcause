<?php
declare(strict_types=1);

// Visitor-facing tour: language choice, visitor profile, the Explore home
// screen, nearby exhibit, map, scanner, exhibit pages, guide and challenge.

require_once __DIR__ . '/i18n.php';
require_once __DIR__ . '/quiz.php';
require_once __DIR__ . '/guide.php';
require_once __DIR__ . '/countries.php';
require_once __DIR__ . '/icons.php';

const VISITOR_COOKIE = 'visitor';
const VISITOR_LIFETIME = 43200; // 12 hours: one museum visit

const AGE_GROUPS = [
    'under8'  => ['age_under8', '0 – 7'],
    'youth'   => ['age_youth', '8 – 12'],
    'teen'    => ['age_teen', '13 – 17'],
    'young'   => ['age_young', '18 – 29'],
    'adult'   => ['age_adult', '30 – 49'],
    'midlife' => ['age_midlife', '50 – 64'],
    'senior'  => ['age_senior', '65+'],
];
const GENDERS = ['male' => 'gender_male', 'female' => 'gender_female', 'unsaid' => 'gender_unsaid'];

const DEFAULT_BRAND_COLOR = '#0d2a66';
const DEFAULT_ACCENT_COLOR = '#f7b500';
const DEFAULT_FLOORPLAN = ['url' => '/assets/img/floorplan.svg', 'width' => 1000, 'height' => 700];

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

/** Form token tied to the visitor cookie, so another site cannot post for them. */
function visitor_form_token(): string
{
    return hash_hmac('sha256', 'visitor-form', (string) ($_COOKIE[VISITOR_COOKIE] ?? ''));
}

function visitor_score(?array $visitor): int
{
    if ($visitor === null) {
        return 0;
    }
    return (int) q('SELECT COALESCE(SUM(points_awarded), 0) FROM visitor_answers WHERE visitor_id = ?', [$visitor['id']])->fetchColumn();
}

// -------------------------------------------------------------- branding ---

function valid_color(?string $value, string $default): string
{
    return is_string($value) && preg_match('/^#[0-9a-f]{6}$/i', $value) ? strtolower($value) : $default;
}

/** White or near-black, whichever reads better on the given background. */
function contrast_color(string $hex): string
{
    [$r, $g, $b] = array_map(fn ($part) => hexdec($part) / 255, str_split(substr($hex, 1), 2));
    $linear = fn ($c) => $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
    $luminance = 0.2126 * $linear($r) + 0.7152 * $linear($g) + 0.0722 * $linear($b);
    return $luminance > 0.4 ? '#101828' : '#ffffff';
}

/** Logo, colours, images and floor plan for the museum, with defaults. */
function brand(array $museum): array
{
    $s = settings((int) $museum['id']);
    $file = fn (string $key, ?string $default) => ($s[$key] ?? '') !== '' ? '/media/' . $s[$key] : $default;
    $plan = DEFAULT_FLOORPLAN;
    if (($s['floorplan_path'] ?? '') !== '' && (int) ($s['floorplan_width'] ?? 0) > 0) {
        $plan = ['url' => '/media/' . $s['floorplan_path'], 'width' => (int) $s['floorplan_width'], 'height' => (int) $s['floorplan_height']];
    }
    return [
        'color'        => valid_color($s['color_brand'] ?? null, DEFAULT_BRAND_COLOR),
        'accent'       => valid_color($s['color_accent'] ?? null, DEFAULT_ACCENT_COLOR),
        'logo'         => $file('logo_path', null),
        'hero_welcome' => $file('hero_welcome_path', '/assets/img/hero-welcome.svg'),
        'hero_explore' => $file('hero_explore_path', '/assets/img/hero-explore.svg'),
        'floorplan'    => $plan,
        'version'      => substr(md5(json_encode([$s['color_brand'] ?? '', $s['color_accent'] ?? ''])), 0, 8),
    ];
}

/** GET /theme.css: the museum's colours as CSS variables. */
function site_theme_css(): void
{
    $museum = site_museum();
    $brand = $museum ? brand($museum) : ['color' => DEFAULT_BRAND_COLOR, 'accent' => DEFAULT_ACCENT_COLOR];
    header('Content-Type: text/css; charset=utf-8');
    header('Cache-Control: public, max-age=86400');
    echo ':root{--brand:' . $brand['color'] . ';--on-brand:' . contrast_color($brand['color'])
        . ';--accent:' . $brand['accent'] . ';--on-accent:' . contrast_color($brand['accent']) . '}';
}

/** Museum-specific text in the visitor's language, else the built-in line. */
function museum_text(array $museum, string $setting, string $fallback): string
{
    $s = settings((int) $museum['id']);
    foreach ([ui_language(), $museum['default_language']] as $language) {
        $text = trim($s[$setting . '_' . $language] ?? '');
        if ($text !== '') {
            return $text;
        }
    }
    return $fallback;
}

// --------------------------------------------------------------- helpers ---

/** Renders a visitor page with the values every page's frame needs. */
function site_render(string $view, array $museum, array $data = [], ?array $visitor = null): void
{
    render('site/' . $view, $data + [
        'museum'    => $museum,
        'brand'     => brand($museum),
        'languages' => museum_languages($museum),
        'language'  => ui_language(),
        'title'     => $museum['name'],
        'showScore' => $museum['score_display'] === 'always' && $visitor !== null,
        'score'     => visitor_score($visitor),
        'back'      => null,
        'nav'       => null,
        'guideOn'   => guide_available($museum),
    ], 'site/layout');
}

function site_message(array $museum, string $heading, string $message, ?array $visitor = null, int $status = 200): never
{
    http_response_code($status);
    site_render('message', $museum, ['heading' => $heading, 'message' => $message, 'back' => '/tour'], $visitor);
    exit;
}

function site_not_found(array $museum): never
{
    site_message($museum, t('not_found_title'), t('not_found_text'), null, 404);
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

/** A path on this site to continue to, or the fallback. Never another site. */
function safe_next(?string $next, string $fallback = '/tour'): string
{
    $next = (string) $next;
    return preg_match('#^/(?!/)[A-Za-z0-9/_\-.?=&%]*$#', $next) ? $next : $fallback;
}

/**
 * The visitor for a tour page. Someone arriving cold (for instance by
 * scanning a QR code with their phone's camera) is sent to choose a
 * language first and then brought back.
 */
function site_gate(array $museum): array
{
    $visitor = visitor($museum, false);
    if ($visitor === null) {
        redirect('/?next=' . rawurlencode($_SERVER['REQUEST_URI'] ?? '/tour'));
    }
    return $visitor;
}

function published_exhibits(array $museum, string $language): array
{
    return q(
        "SELECT e.id, e.code, e.location, e.map_x, e.map_y,
                COALESCE(NULLIF(t.title, ''), d.title, '') AS title,
                COALESCE(NULLIF(t.description, ''), d.description, '') AS description
           FROM exhibits e
           LEFT JOIN exhibit_translations t ON t.exhibit_id = e.id AND t.language = ?
           LEFT JOIN exhibit_translations d ON d.exhibit_id = e.id AND d.language = ?
          WHERE e.museum_id = ? AND e.status = 'published'
          ORDER BY e.sort_order, e.id",
        [$language, $museum['default_language'], $museum['id']]
    )->fetchAll();
}

function visited_ids(array $visitor): array
{
    return array_map('intval', q('SELECT exhibit_id FROM visitor_visits WHERE visitor_id = ?', [$visitor['id']])->fetchAll(PDO::FETCH_COLUMN));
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

/** An exhibit's text in the visitor's language, falling back to the default. */
function exhibit_text(array $museum, array $exhibit): array
{
    $fields = ['title', 'description', 'knowledge', 'more_info', 'suggestions'];
    $translations = exhibit_translations((int) $exhibit['id']);
    $fallback = $translations[$museum['default_language']] ?? [];
    $text = $translations[ui_language()] ?? [];
    foreach ($fields as $field) {
        if (trim((string) ($text[$field] ?? '')) === '') {
            $text[$field] = (string) ($fallback[$field] ?? '');
        }
    }
    return $text;
}

/** The first sentence or so of a text, for cards and teasers. */
function teaser(string $text, int $limit = 90): string
{
    $text = trim(preg_replace('/\s+/', ' ', $text));
    if (preg_match('/^(.{20,' . $limit . '}?[.!?])(\s|$)/u', $text, $match)) {
        return $match[1];
    }
    return mb_strlen($text) > $limit ? rtrim(mb_substr($text, 0, $limit - 1)) . '…' : $text;
}

function first_image(int $exhibitId): ?string
{
    $asset = q("SELECT file_path FROM media_assets WHERE exhibit_id = ? AND type = 'image' ORDER BY sort_order, id LIMIT 1", [$exhibitId])->fetch();
    return $asset ? '/media/' . $asset['file_path'] : null;
}

/** Non-empty lines of a text field, as a list. */
function text_lines(string $text, int $max = 4): array
{
    $lines = array_values(array_filter(array_map('trim', preg_split('/\R/', $text)), fn ($line) => $line !== ''));
    return array_slice($lines, 0, $max);
}

// ------------------------------------------------- welcome and profile ---

function site_home(): void
{
    $museum = site_boot();
    $visitor = visitor($museum, false);
    site_render('welcome', $museum, [
        'tagline'   => museum_text($museum, 'tagline_welcome', t('welcome_intro')),
        'next'      => safe_next($_GET['next'] ?? null),
        'returning' => $visitor !== null,
    ], $visitor);
}

/** GET /start?lang=xx: the language buttons on the welcome screen. */
function site_start(): void
{
    $museum = site_boot();
    $visitor = visitor($museum);
    $next = safe_next($_GET['next'] ?? null);
    redirect($visitor['profile_done'] ? $next : '/profile?next=' . rawurlencode($next));
}

function site_profile(): void
{
    $museum = site_boot();
    $visitor = site_gate($museum);
    site_render('profile', $museum, [
        'visitor'   => $visitor,
        'countries' => countries(ui_language()),
        'next'      => safe_next($_GET['next'] ?? null),
        'token'     => visitor_form_token(),
        'back'      => $visitor['profile_done'] ? '/tour' : '/',
        'title'     => t('profile_title'),
    ], $visitor);
}

function site_profile_save(): void
{
    $museum = site_boot();
    $visitor = visitor($museum, false);
    $next = safe_next($_POST['next'] ?? null);
    if ($visitor === null || !hash_equals(visitor_form_token(), (string) ($_POST['token'] ?? ''))) {
        redirect('/');
    }
    if (isset($_POST['skip'])) {
        q('UPDATE visitors SET profile_done = 1 WHERE id = ?', [$visitor['id']]);
        redirect($next);
    }
    $country = strtoupper((string) ($_POST['country'] ?? ''));
    $age = (string) ($_POST['age_group'] ?? '');
    $gender = (string) ($_POST['gender'] ?? '');
    q('UPDATE visitors SET country = ?, age_group = ?, gender = ?, profile_done = 1 WHERE id = ?', [
        in_array($country, country_codes(), true) ? $country : null,
        isset(AGE_GROUPS[$age]) ? $age : null,
        isset(GENDERS[$gender]) ? $gender : null,
        $visitor['id'],
    ]);
    redirect($next);
}

// ------------------------------------------------------------- explore ---

function site_tour(): void
{
    $museum = site_boot();
    $visitor = site_gate($museum);
    $exhibits = published_exhibits($museum, ui_language());
    site_render('tour', $museum, [
        'tagline'  => museum_text($museum, 'tagline_explore', t('explore_intro')),
        'exhibits' => $exhibits,
        'visited'  => visited_ids($visitor),
        'showList' => (bool) $museum['show_exhibit_list'],
        'nav'      => 'explore',
    ], $visitor);
}

/** "There's a story nearby": the next exhibit in tour order not yet visited. */
function site_nearby(): void
{
    $museum = site_boot();
    $visitor = site_gate($museum);
    $visited = visited_ids($visitor);
    $next = null;
    foreach (published_exhibits($museum, ui_language()) as $exhibit) {
        if (!in_array((int) $exhibit['id'], $visited, true)) {
            $next = $exhibit;
            break;
        }
    }
    site_render('nearby', $museum, [
        'exhibit' => $next,
        'image'   => $next ? first_image((int) $next['id']) : null,
        'back'    => '/tour',
        'nav'     => 'explore',
        'title'   => t('nearby_title'),
    ], $visitor);
}

function site_map(): void
{
    $museum = site_boot();
    $visitor = site_gate($museum);
    $pins = array_values(array_filter(published_exhibits($museum, ui_language()), fn ($e) => $e['map_x'] !== null && $e['map_y'] !== null));
    site_render('map', $museum, [
        'pins'    => $pins,
        'visited' => visited_ids($visitor),
        'canOpen' => (bool) $museum['show_exhibit_list'],
        'nav'     => 'map',
        'title'   => t('museum_map'),
    ], $visitor);
}

/** The typed-code form lands here. */
function site_go(): void
{
    $museum = site_boot();
    $code = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) ($_GET['code'] ?? '')));
    $found = $code !== '' && q(
        "SELECT 1 FROM exhibits WHERE code = ? AND museum_id = ? AND status = 'published'",
        [$code, $museum['id']]
    )->fetchColumn();
    redirect($found ? '/e/' . $code : '/scan?code_error=1#code');
}

function site_scan(): void
{
    $museum = site_boot();
    $visitor = site_gate($museum);
    site_render('scan', $museum, [
        'codeError' => isset($_GET['code_error']),
        'back'      => '/tour',
        'title'     => t('scan_title'),
    ], $visitor);
}

function site_exhibit(string $code): void
{
    $museum = site_boot();
    $exhibit = find_published_exhibit($museum, $code);
    $visitor = site_gate($museum);
    q('INSERT IGNORE INTO visitor_visits (visitor_id, exhibit_id) VALUES (?, ?)', [$visitor['id'], $exhibit['id']]);

    $text = exhibit_text($museum, $exhibit);
    // Media tagged with a language shows only in that language; untagged
    // media shows in all of them.
    $media = q(
        'SELECT * FROM media_assets WHERE exhibit_id = ? AND (language IS NULL OR language = ?) ORDER BY sort_order, id',
        [$exhibit['id'], ui_language()]
    )->fetchAll();
    $ofType = fn (string $type) => array_values(array_filter($media, fn ($asset) => $asset['type'] === $type));

    $questionCount = (int) q('SELECT COUNT(*) FROM quiz_questions WHERE exhibit_id = ?', [$exhibit['id']])->fetchColumn();
    $answeredCount = (int) q(
        'SELECT COUNT(*) FROM visitor_answers a JOIN quiz_questions qq ON qq.id = a.question_id WHERE a.visitor_id = ? AND qq.exhibit_id = ?',
        [$visitor['id'], $exhibit['id']]
    )->fetchColumn();

    site_render('exhibit', $museum, [
        'exhibit'  => $exhibit,
        'text'     => $text,
        'videos'   => $ofType('video'),
        'images'   => $ofType('image'),
        'audio'    => $ofType('audio'),
        'hasQuiz'  => $questionCount > 0,
        'quizDone' => $questionCount > 0 && $answeredCount >= $questionCount,
        'title'    => $text['title'],
        'back'     => '/tour',
    ], $visitor);
}

// --------------------------------------------------------------- guide ---

/** GET /guide (whole museum) or /guide?e=CODE (one exhibit). */
function site_guide(): void
{
    $museum = site_boot();
    $visitor = site_gate($museum);
    if (!guide_available($museum)) {
        site_message($museum, t('ask_guide'), t('guide_off'), $visitor);
    }

    $exhibit = null;
    $text = null;
    $code = (string) ($_GET['e'] ?? '');
    if ($code !== '') {
        $exhibit = find_published_exhibit($museum, $code);
        $text = exhibit_text($museum, $exhibit);
        $suggestions = text_lines($text['suggestions']);
    } else {
        $suggestions = text_lines(museum_text($museum, 'guide_suggestions', ''));
    }

    site_render('guide', $museum, [
        'exhibit'     => $exhibit,
        'text'        => $text,
        'suggestions' => $suggestions,
        'log'         => guide_history($visitor, $exhibit),
        'askUrl'      => $exhibit ? '/e/' . $exhibit['code'] . '/ask' : '/guide/ask',
        'canListen'   => guide_can_listen($museum),
        'token'       => visitor_form_token(),
        'back'        => $exhibit ? '/e/' . $exhibit['code'] : null,
        'nav'         => $exhibit ? null : 'guide',
        'title'       => t('ask_guide'),
    ], $visitor);
}

// ------------------------------------------------- quiz and challenge ---

/** Every published exhibit's questions, in tour order: the Museum Challenge. */
function challenge_questions(array $museum): array
{
    $questions = [];
    foreach (published_exhibits($museum, ui_language()) as $exhibit) {
        foreach (quiz_questions((int) $exhibit['id'], ui_language(), $museum['default_language']) as $question) {
            $questions[] = $question + ['context' => $exhibit['title']];
        }
    }
    return $questions;
}

/**
 * Shows one step of a quiz: the next unanswered question, feedback on the
 * question just answered, or the results. The same answers table serves an
 * exhibit's own quiz and the museum-wide challenge.
 */
function quiz_page(array $museum, array $visitor, array $questions, string $url, array $frame): void
{
    $answers = [];
    if ($questions) {
        $in = implode(',', array_fill(0, count($questions), '?'));
        $rows = q(
            "SELECT * FROM visitor_answers WHERE visitor_id = ? AND question_id IN ($in)",
            array_merge([$visitor['id']], array_column($questions, 'id'))
        );
        foreach ($rows as $row) {
            $answers[(int) $row['question_id']] = $row;
        }
    }
    $remaining = array_values(array_filter($questions, fn ($question) => !isset($answers[$question['id']])));
    $common = $frame + ['url' => $url, 'total' => count($questions)];

    $answeredId = (int) ($_GET['answered'] ?? 0);
    if ($answeredId && isset($answers[$answeredId])) {
        site_render('quiz_feedback', $museum, $common + [
            'question' => current(array_filter($questions, fn ($q) => $q['id'] === $answeredId)),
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

/** Marks a submitted answer on the server and stores it once. */
function quiz_answer(array $museum, array $questions, string $url): never
{
    $visitor = visitor($museum, false);
    if ($visitor === null || !hash_equals(visitor_form_token(), (string) ($_POST['token'] ?? ''))) {
        redirect($url);
    }
    $questionId = (int) ($_POST['question'] ?? 0);
    $question = current(array_filter($questions, fn ($q) => $q['id'] === $questionId));
    if (!$question) {
        redirect($url);
    }

    $chosen = array_values(array_unique(array_map('intval', (array) ($_POST['option'] ?? []))));
    $valid = array_column($question['options'], 'id');
    if (!$chosen || array_diff($chosen, $valid) || ($question['type'] === 'single' && count($chosen) !== 1)) {
        redirect($url . '?pick=1');
    }

    // The answer is right only when the chosen options are exactly the
    // correct ones.
    $correct = array_column(array_filter($question['options'], fn ($o) => $o['is_correct']), 'id');
    sort($chosen);
    sort($correct);
    $isCorrect = $chosen === $correct;

    q(
        'INSERT IGNORE INTO visitor_answers (visitor_id, question_id, is_correct, points_awarded) VALUES (?, ?, ?, ?)',
        [$visitor['id'], $question['id'], $isCorrect ? 1 : 0, $isCorrect ? $question['points'] : 0]
    );
    redirect($url . '?answered=' . $question['id']);
}

function site_quiz(string $code): void
{
    $museum = site_boot();
    $exhibit = find_published_exhibit($museum, $code);
    $visitor = site_gate($museum);
    $text = exhibit_text($museum, $exhibit);
    $questions = quiz_questions((int) $exhibit['id'], ui_language(), $museum['default_language']);
    if (!$questions) {
        redirect('/e/' . $exhibit['code']);
    }
    quiz_page($museum, $visitor, $questions, '/e/' . $exhibit['code'] . '/quiz', [
        'heading'  => t('quiz'),
        'intro'    => $text['title'],
        'back'     => '/e/' . $exhibit['code'],
        'doneUrl'  => '/e/' . $exhibit['code'],
        'doneText' => t('back_to_exhibit'),
        'title'    => t('quiz') . ' · ' . $text['title'],
    ]);
}

function site_quiz_answer(string $code): void
{
    $museum = site_boot();
    $exhibit = find_published_exhibit($museum, $code);
    quiz_answer($museum, quiz_questions((int) $exhibit['id'], ui_language(), $museum['default_language']), '/e/' . $exhibit['code'] . '/quiz');
}

function site_challenge(): void
{
    $museum = site_boot();
    $visitor = site_gate($museum);
    $questions = challenge_questions($museum);
    if (!$questions) {
        site_message($museum, t('museum_challenge'), t('challenge_empty'), $visitor);
    }
    quiz_page($museum, $visitor, $questions, '/challenge', [
        'heading'  => t('museum_challenge'),
        'intro'    => t('challenge_intro'),
        'back'     => '/tour',
        'nav'      => 'challenge',
        'doneUrl'  => '/tour',
        'doneText' => t('back_to_tour'),
        'title'    => t('museum_challenge'),
    ]);
}

function site_challenge_answer(): void
{
    $museum = site_boot();
    quiz_answer($museum, challenge_questions($museum), '/challenge');
}
