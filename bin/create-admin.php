#!/usr/bin/env php
<?php
declare(strict_types=1);

// Creates an admin user, and the museum if there is none yet.
//
//   php bin/create-admin.php <email> [museum name] [password]
//
// With no password, a random one is generated and printed once.
// Running it for an email that already exists resets that user's password.

require __DIR__ . '/../src/lib.php';

$email = $argv[1] ?? '';
$museumName = $argv[2] ?? 'My Museum';
$password = $argv[3] ?? '';

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Usage: php bin/create-admin.php <email> [museum name] [password]\n");
    exit(1);
}
if ($password === '') {
    $password = rtrim(strtr(base64_encode(random_bytes(12)), '+/', 'xy'), '=');
}

$museumId = q('SELECT id FROM museums ORDER BY id LIMIT 1')->fetchColumn();
if (!$museumId) {
    q('INSERT INTO museums (name) VALUES (?)', [$museumName]);
    $museumId = db()->lastInsertId();
    echo "Created museum: {$museumName}\n";
}

$hash = password_hash($password, PASSWORD_DEFAULT);
$existing = q('SELECT id FROM users WHERE email = ?', [$email])->fetchColumn();
if ($existing) {
    q('UPDATE users SET password_hash = ? WHERE id = ?', [$hash, $existing]);
    echo "Password reset for {$email}\n";
} else {
    q('INSERT INTO users (museum_id, email, password_hash, role) VALUES (?, ?, ?, ?)', [$museumId, $email, $hash, 'admin']);
    echo "Created admin {$email}\n";
}
echo "Password: {$password}\n";
