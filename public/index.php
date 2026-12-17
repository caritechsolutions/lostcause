<?php
declare(strict_types=1);

// Front controller: every request that is not a static file lands here.

require __DIR__ . '/../src/lib.php';
require __DIR__ . '/../src/admin.php';
require __DIR__ . '/../src/site.php';
require __DIR__ . '/../src/admin_ai.php';
require __DIR__ . '/../src/admin_site.php';

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; media-src 'self' blob:; frame-ancestors 'none'");

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$path = rawurldecode((string) (parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/'));
$path = $path === '/' ? '/' : rtrim($path, '/');
$isAdmin = $path === '/admin' || str_starts_with($path, '/admin/');

// Only the admin uses PHP sessions. Visitors are tracked by their own
// cookie (see src/site.php) so a long video cannot time their tour out.
if ($isAdmin) {
    boot_session();
}

// [method, pattern, handler, needs admin sign-in]
$routes = [
    ['GET',  '#^/$#',                                    'site_home',            false],
    ['GET',  '#^/start$#',                               'site_start',           false],
    ['GET',  '#^/profile$#',                             'site_profile',         false],
    ['POST', '#^/profile$#',                             'site_profile_save',    false],
    ['GET',  '#^/tour$#',                                'site_tour',            false],
    ['GET',  '#^/nearby$#',                              'site_nearby',          false],
    ['GET',  '#^/map$#',                                 'site_map',             false],
    ['GET',  '#^/go$#',                                  'site_go',              false],
    ['GET',  '#^/scan$#',                                'site_scan',            false],
    ['GET',  '#^/guide$#',                               'site_guide',           false],
    ['POST', '#^/guide/ask$#',                           'site_ask_museum',      false],
    ['GET',  '#^/guide/audio/(\d+)$#',                   'site_guide_audio',     false],
    ['GET',  '#^/challenge$#',                           'site_challenge',       false],
    ['POST', '#^/challenge$#',                           'site_challenge_answer', false],
    ['GET',  '#^/theme\.css$#',                          'site_theme_css',       false],
    ['GET',  '#^/e/([A-Za-z0-9]{4,16})$#',               'site_exhibit',         false],
    ['GET',  '#^/e/([A-Za-z0-9]{4,16})/quiz$#',          'site_quiz',            false],
    ['POST', '#^/e/([A-Za-z0-9]{4,16})/quiz$#',          'site_quiz_answer',     false],
    ['POST', '#^/e/([A-Za-z0-9]{4,16})/ask$#',           'site_ask',             false],

    ['GET',  '#^/admin/login$#',                         'admin_login_form',     false],
    ['POST', '#^/admin/login$#',                         'admin_login',          false],
    ['POST', '#^/admin/logout$#',                        'admin_logout',         true],

    ['GET',  '#^/admin$#',                               'admin_exhibits',       true],
    ['GET',  '#^/admin/exhibits/new$#',                  'admin_exhibit_new',    true],
    ['POST', '#^/admin/exhibits$#',                      'admin_exhibit_save',   true],
    ['GET',  '#^/admin/exhibits/(\d+)$#',                'admin_exhibit_edit',   true],
    ['POST', '#^/admin/exhibits/(\d+)$#',                'admin_exhibit_save',   true],
    ['POST', '#^/admin/exhibits/(\d+)/delete$#',         'admin_exhibit_delete', true],
    ['POST', '#^/admin/exhibits/(\d+)/media$#',          'admin_media_upload',   true],
    ['POST', '#^/admin/exhibits/(\d+)/media/(\d+)/delete$#', 'admin_media_delete', true],
    ['GET',  '#^/admin/exhibits/(\d+)/questions/new$#',  'admin_question_form',  true],
    ['POST', '#^/admin/exhibits/(\d+)/questions/new$#',  'admin_question_save',  true],
    ['GET',  '#^/admin/exhibits/(\d+)/questions/(\d+)$#', 'admin_question_form', true],
    ['POST', '#^/admin/exhibits/(\d+)/questions/(\d+)$#', 'admin_question_save', true],
    ['POST', '#^/admin/exhibits/(\d+)/questions/(\d+)/delete$#', 'admin_question_delete', true],

    ['POST', '#^/admin/exhibits/(\d+)/narration$#',      'admin_narration',      true],
    ['GET',  '#^/admin/ai$#',                            'admin_ai',             true],
    ['POST', '#^/admin/ai$#',                            'admin_ai_save',        true],
    ['GET',  '#^/admin/ai/options$#',                    'admin_ai_options',     true],
    ['POST', '#^/admin/ai/test$#',                       'admin_ai_test',        true],
    ['GET',  '#^/admin/map$#',                           'admin_map',            true],
    ['POST', '#^/admin/map$#',                           'admin_map_save',       true],
    ['POST', '#^/admin/map/plan$#',                      'admin_map_plan',       true],
    ['GET',  '#^/admin/visitors$#',                      'admin_visitors',       true],
    ['GET',  '#^/admin/account$#',                       'admin_account',        true],
    ['POST', '#^/admin/account$#',                       'admin_account_save',   true],
    ['GET',  '#^/admin/qr$#',                            'admin_qr',             true],
    ['GET',  '#^/admin/settings$#',                      'admin_settings',       true],
    ['POST', '#^/admin/settings$#',                      'admin_settings_save',  true],
];

foreach ($routes as [$routeMethod, $pattern, $handler, $needsLogin]) {
    if ($method !== $routeMethod || !preg_match($pattern, $path, $matches)) {
        continue;
    }
    if ($needsLogin) {
        require_login();
    }
    // Admin forms carry a session token. Visitor forms check their own
    // token inside the handler.
    if ($method === 'POST' && $isAdmin) {
        // A body larger than post_max_size arrives with $_POST and $_FILES
        // both empty, so report it as an oversized upload, not a bad token.
        if (empty($_POST) && empty($_FILES) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
            flash('That upload is larger than the ' . human_size(max_upload_bytes()) . ' limit.', 'error');
            redirect(preg_match('#^/admin/exhibits/(\d+)/media$#', $path, $m) ? '/admin/exhibits/' . $m[1] . '#media' : '/admin');
        }
        csrf_check();
    }
    $handler(...array_slice($matches, 1));
    exit;
}

if ($isAdmin) {
    not_found();
}
site_not_found(site_boot());
