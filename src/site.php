<?php
declare(strict_types=1);

// Visitor-facing pages. For now: a landing page and the page an exhibit QR
// code opens. Access codes, scanning, quizzes and the AI guide come later.

function site_museum(): ?array
{
    return q('SELECT * FROM museums ORDER BY id LIMIT 1')->fetch() ?: null;
}

/** Visitor's language: ?lang=, then cookie, then the museum default. */
function visitor_language(array $museum): string
{
    $languages = museum_languages($museum);
    $asked = (string) ($_GET['lang'] ?? '');
    if (isset($languages[$asked])) {
        setcookie('lang', $asked, [
            'expires'  => time() + 86400 * 30,
            'path'     => '/',
            'secure'   => is_https(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        return $asked;
    }
    $saved = (string) ($_COOKIE['lang'] ?? '');
    return isset($languages[$saved]) ? $saved : $museum['default_language'];
}

function site_home(): void
{
    $museum = site_museum();
    render('site/message', [
        'title'   => $museum['name'] ?? 'Museum tour',
        'message' => 'Scan the code beside an exhibit to begin.',
        'museum'  => $museum,
    ], 'site/layout');
}

function site_exhibit(string $code): void
{
    $exhibit = q("SELECT * FROM exhibits WHERE code = ? AND status = 'published'", [strtoupper($code)])->fetch();
    if (!$exhibit) {
        not_found();
    }
    $museum = q('SELECT * FROM museums WHERE id = ?', [$exhibit['museum_id']])->fetch();
    $languages = museum_languages($museum);
    $language = visitor_language($museum);

    $translations = exhibit_translations((int) $exhibit['id']);
    $fallback = $translations[$museum['default_language']] ?? ['title' => '', 'description' => ''];
    $text = $translations[$language] ?? $fallback;
    if (trim($text['title']) === '') {
        $text['title'] = $fallback['title'];
    }
    if (trim($text['description']) === '') {
        $text['description'] = $fallback['description'];
    }

    // Media tagged with a language shows only in that language; untagged
    // media shows in all of them.
    $media = q(
        'SELECT * FROM media_assets WHERE exhibit_id = ? AND (language IS NULL OR language = ?) ORDER BY sort_order, id',
        [$exhibit['id'], $language]
    )->fetchAll();

    render('site/exhibit', [
        'museum'    => $museum,
        'exhibit'   => $exhibit,
        'text'      => $text,
        'media'     => $media,
        'languages' => $languages,
        'language'  => $language,
        'title'     => $text['title'],
    ], 'site/layout');
}
