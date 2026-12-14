#!/usr/bin/env php
<?php
declare(strict_types=1);

// Applies any database/migrations/*.sql file that has not been applied yet.
// Safe to run repeatedly; install.sh runs it on every install and update.

require __DIR__ . '/../src/lib.php';

$pdo = db();
$pdo->exec(
    'CREATE TABLE IF NOT EXISTS schema_migrations (
        version    VARCHAR(190) PRIMARY KEY,
        applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
);
$applied = $pdo->query('SELECT version FROM schema_migrations')->fetchAll(PDO::FETCH_COLUMN);

$files = glob(__DIR__ . '/../database/migrations/*.sql') ?: [];
sort($files);
$ran = 0;

foreach ($files as $file) {
    $version = basename($file, '.sql');
    if (in_array($version, $applied, true)) {
        continue;
    }
    // Drop comment lines, then split on a semicolon at the end of a line.
    $sql = preg_replace('/^\s*--.*$/m', '', (string) file_get_contents($file));
    foreach (preg_split('/;\s*$/m', $sql) as $statement) {
        if (trim($statement) !== '') {
            $pdo->exec($statement);
        }
    }
    q('INSERT INTO schema_migrations (version) VALUES (?)', [$version]);
    echo "Applied {$version}\n";
    $ran++;
}

echo $ran === 0 ? "Database is up to date.\n" : "Applied {$ran} migration(s).\n";
