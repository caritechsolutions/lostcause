#!/usr/bin/env php
<?php
declare(strict_types=1);

// Generates AI narration for exhibits using the voice saved in Admin > AI.
//
//   php bin/narrate.php             every exhibit, every language with a description
//   php bin/narrate.php --missing   only where there is no generated narration yet
//
// Generating again replaces the earlier generated narration. Uploaded
// recordings are never touched, except the robot-voice placeholder files
// that early versions of the demo data shipped, which are removed.

require __DIR__ . '/../src/lib.php';
require __DIR__ . '/../src/admin.php';
require __DIR__ . '/../src/i18n.php';
require __DIR__ . '/../src/guide.php';
require __DIR__ . '/../src/admin_ai.php';

$onlyMissing = in_array('--missing', $argv, true);
$museum = q('SELECT * FROM museums ORDER BY id LIMIT 1')->fetch();
if (!$museum) {
    fwrite(STDERR, "No museum yet.\n");
    exit(1);
}
if (ai_provider(settings((int) $museum['id']), 'speech') === '') {
    fwrite(STDERR, "No voice provider is set up. Choose one under AI in the admin, save, and run this again.\n");
    exit(1);
}

// Files made here must belong to the web server so the admin can manage them.
$owner = fileowner(media_dir());
$group = filegroup(media_dir());
$own = function (string $path) use ($owner, $group): void {
    if (function_exists('posix_geteuid') && posix_geteuid() === 0) {
        @chown($path, $owner);
        @chgrp($path, $group);
    }
};

$placeholders = q(
    "SELECT m.id, m.file_path FROM media_assets m JOIN exhibits e ON e.id = m.exhibit_id
      WHERE e.is_demo = 1 AND m.type = 'audio' AND m.source = 'upload'
        AND m.caption IN ('Narration (placeholder voice)', 'Narración (voz de muestra)')"
)->fetchAll();
foreach ($placeholders as $asset) {
    q('DELETE FROM media_assets WHERE id = ?', [$asset['id']]);
    @unlink(media_dir() . '/' . $asset['file_path']);
}
if ($placeholders) {
    echo 'Removed ' . count($placeholders) . " placeholder narration file(s).\n";
}

$languages = museum_languages($museum);
$exhibits = q('SELECT * FROM exhibits WHERE museum_id = ? ORDER BY sort_order, id', [$museum['id']])->fetchAll();
$made = 0;
$failed = 0;

foreach ($exhibits as $exhibit) {
    $translations = exhibit_translations((int) $exhibit['id']);
    $label = $translations[$museum['default_language']]['title'] ?? ('Exhibit ' . $exhibit['id']);
    foreach ($languages as $code => $name) {
        if (trim((string) ($translations[$code]['description'] ?? '')) === '') {
            continue;
        }
        $exists = q("SELECT 1 FROM media_assets WHERE exhibit_id = ? AND language = ? AND source = 'tts' LIMIT 1", [$exhibit['id'], $code])->fetchColumn();
        if ($onlyMissing && $exists) {
            continue;
        }
        try {
            generate_narration($museum, $exhibit, $code);
            $dir = media_dir() . '/' . $exhibit['museum_id'] . '/' . $exhibit['id'];
            $own(dirname($dir));
            $own($dir);
            foreach (glob($dir . '/*') ?: [] as $file) {
                $own($file);
            }
            echo "Generated: {$label} ({$name})\n";
            $made++;
        } catch (AiException $error) {
            echo "FAILED:    {$label} ({$name}): {$error->getMessage()}\n";
            $failed++;
        }
    }
}

echo "Done. {$made} narration(s) generated" . ($failed ? ", {$failed} failed" : '') . ".\n";
exit($failed ? 1 : 0);
