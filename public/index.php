<?php
declare(strict_types=1);

// Front controller: every request that is not a static file lands here.

require __DIR__ . '/../src/lib.php';
require __DIR__ . '/../src/admin.php';
require __DIR__ . '/../src/site.php';

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; frame-ancestors 'none'");

boot_session();

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$path = rawurldecode((string) (parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/'));
$path = $path === '/' ? '/' : rtrim($path, '/');

// [method, pattern, handler, needs sign-in]
$routes = [
    ['GET',  '#^/$#',                                    'site_home',            false],
    ['GET',  '#^/e/([A-Za-z0-9]{4,16})$#',               'site_exhibit',         false],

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
    if ($method === 'POST') {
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

not_found();
