<?php
declare(strict_types=1);

// Shared helpers: config, database, sessions, CSRF, views, auth.

const APP_ROOT = __DIR__ . '/..';

function config(?string $key = null, mixed $default = null): mixed
{
    static $config = null;
    if ($config === null) {
        $file = APP_ROOT . '/config/config.php';
        if (!is_file($file)) {
            if (PHP_SAPI !== 'cli') {
                http_response_code(500);
            }
            exit("Missing config/config.php. Run install.sh or copy config/config.example.php.\n");
        }
        $config = require $file;
    }
    if ($key === null) {
        return $config;
    }
    return $config[$key] ?? $default;
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $c = config('db');
        $dsn = !empty($c['socket'])
            ? "mysql:unix_socket={$c['socket']};dbname={$c['name']};charset=utf8mb4"
            : "mysql:host={$c['host']};dbname={$c['name']};charset=utf8mb4";
        $pdo = new PDO($dsn, $c['user'], $c['pass'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }
    return $pdo;
}

/** Run a prepared statement and return it. */
function q(string $sql, array $params = []): PDOStatement
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
}

function boot_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    session_name('lostcause');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function redirect(string $path): never
{
    header('Location: ' . $path, true, 303);
    exit;
}

function not_found(): never
{
    http_response_code(404);
    render('site/message', ['title' => 'Not found', 'heading' => 'Not found', 'message' => 'That page does not exist.'], 'site/layout');
    exit;
}

// ---------------------------------------------------------------- flash ---

function flash(string $message, string $type = 'ok'): void
{
    $_SESSION['flash'][] = ['message' => $message, 'type' => $type];
}

function take_flashes(): array
{
    $flashes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $flashes;
}

// ----------------------------------------------------------------- CSRF ---

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    $sent = $_POST['_csrf'] ?? '';
    if (!is_string($sent) || empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $sent)) {
        http_response_code(419);
        render('site/message', [
            'title'   => 'Session expired',
            'heading' => 'Session expired',
            'message' => 'Please go back, reload the page and try again.',
        ], 'site/layout');
        exit;
    }
}

// ---------------------------------------------------------------- views ---

function render(string $view, array $data = [], string $layout = 'admin/layout'): void
{
    extract($data, EXTR_SKIP);
    ob_start();
    require APP_ROOT . '/views/' . $view . '.php';
    $content = ob_get_clean();
    require APP_ROOT . '/views/' . $layout . '.php';
}

// ----------------------------------------------------------------- auth ---

function current_user(): ?array
{
    static $user = false;
    if ($user === false) {
        $user = null;
        if (!empty($_SESSION['user_id'])) {
            $user = q('SELECT id, museum_id, email, name, role FROM users WHERE id = ?', [$_SESSION['user_id']])->fetch() ?: null;
        }
    }
    return $user;
}

function require_login(): array
{
    $user = current_user();
    if ($user === null) {
        redirect('/admin/login');
    }
    return $user;
}

/** The museum the signed-in admin belongs to. */
function current_museum(): array
{
    static $museum = null;
    if ($museum === null) {
        $user = require_login();
        $museum = q('SELECT * FROM museums WHERE id = ?', [$user['museum_id']])->fetch();
        if (!$museum) {
            http_response_code(500);
            exit('Your account is not attached to a museum.');
        }
    }
    return $museum;
}

const LOGIN_MAX_FAILURES = 10;
const LOGIN_WINDOW_MINUTES = 15;

function login_blocked(string $ip): bool
{
    $count = q(
        'SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND attempted_at > (NOW() - INTERVAL ' . LOGIN_WINDOW_MINUTES . ' MINUTE)',
        [$ip]
    )->fetchColumn();
    return (int) $count >= LOGIN_MAX_FAILURES;
}

// ------------------------------------------------------------ languages ---

/** Languages enabled for a museum, as code => display name. */
function museum_languages(array $museum): array
{
    $known = config('languages', ['en' => 'English']);
    $enabled = [];
    foreach (array_filter(array_map('trim', explode(',', $museum['languages']))) as $code) {
        if (isset($known[$code])) {
            $enabled[$code] = $known[$code];
        }
    }
    if (!isset($enabled[$museum['default_language']]) && isset($known[$museum['default_language']])) {
        $enabled = [$museum['default_language'] => $known[$museum['default_language']]] + $enabled;
    }
    return $enabled ?: ['en' => 'English'];
}

// ---------------------------------------------------------------- media ---

function media_dir(): string
{
    return rtrim((string) config('media_dir', APP_ROOT . '/storage/media'), '/');
}

function media_url(array $asset): string
{
    return '/media/' . $asset['file_path'];
}

function human_size(int $bytes): string
{
    $units = ['B', 'KB', 'MB', 'GB'];
    $i = 0;
    $size = (float) $bytes;
    while ($size >= 1024 && $i < count($units) - 1) {
        $size /= 1024;
        $i++;
    }
    return ($i === 0 ? (string) $bytes : number_format($size, 1)) . ' ' . $units[$i];
}

/** php.ini sizes such as "512M" in bytes. */
function ini_bytes(string $key): int
{
    $value = trim((string) ini_get($key));
    $number = (int) $value;
    return match (strtolower(substr($value, -1))) {
        'g' => $number * 1024 ** 3,
        'm' => $number * 1024 ** 2,
        'k' => $number * 1024,
        default => $number,
    };
}

function max_upload_bytes(): int
{
    return min(ini_bytes('upload_max_filesize'), ini_bytes('post_max_size'));
}
