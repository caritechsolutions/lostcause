<?php
// Copy to config/config.php (install.sh does this for you and fills in the
// database password). config/config.php is not tracked by git.
return [
    'db' => [
        'host'   => 'localhost',
        'socket' => '/run/mysqld/mysqld.sock', // set to null to connect over TCP
        'name'   => 'lostcause',
        'user'   => 'lostcause',
        'pass'   => 'change-me',
    ],

    // Where uploaded videos, photos and audio are kept. nginx serves this
    // folder at /media/.
    'media_dir' => __DIR__ . '/../storage/media',

    // Languages the platform knows about. Each museum picks from these in
    // Admin > Settings.
    'languages' => [
        'en' => 'English',
        'es' => 'Español',
        'fr' => 'Français',
    ],

    // AI provider addresses. Leave commented out to use the providers'
    // normal addresses; set one to use a regional host or a test server.
    // 'ai_endpoints' => [
    //     'openai'     => 'https://api.openai.com/v1',
    //     'anthropic'  => 'https://api.anthropic.com/v1',
    //     'elevenlabs' => 'https://api.elevenlabs.io',
    // ],
];
