#!/usr/bin/env php
<?php
declare(strict_types=1);

// Adds three sample exhibits with media and quizzes, so the tour can be
// tried before real content exists.
//
//   php bin/seed-demo.php            add the demo exhibits
//   php bin/seed-demo.php --remove   delete them again (and their files)
//
// Demo exhibits are flagged in the database, so removing them never touches
// exhibits created in the admin.

require __DIR__ . '/../src/lib.php';
require __DIR__ . '/../src/admin.php';

const DEMO_MEDIA = __DIR__ . '/../database/demo/media';

$museum = q('SELECT * FROM museums ORDER BY id LIMIT 1')->fetch();
if (!$museum) {
    fwrite(STDERR, "No museum yet. Run bin/create-admin.php first.\n");
    exit(1);
}

if (in_array('--remove', $argv, true)) {
    $exhibits = q('SELECT id, museum_id FROM exhibits WHERE is_demo = 1 AND museum_id = ?', [$museum['id']])->fetchAll();
    foreach ($exhibits as $exhibit) {
        $files = q('SELECT file_path FROM media_assets WHERE exhibit_id = ?', [$exhibit['id']])->fetchAll(PDO::FETCH_COLUMN);
        q('DELETE FROM exhibits WHERE id = ?', [$exhibit['id']]);
        foreach ($files as $path) {
            @unlink(media_dir() . '/' . $path);
        }
        @rmdir(media_dir() . '/' . $exhibit['museum_id'] . '/' . $exhibit['id']);
    }
    echo 'Removed ' . count($exhibits) . " demo exhibit(s).\n";
    exit(0);
}

$sample = [
    'en' => 'This is sample content. Replace it with your own exhibit text.',
    'es' => 'Este es un contenido de muestra. Sustitúyalo por el texto de su propia pieza.',
];

$exhibits = [
    [
        'location' => 'Demo gallery · Stop 1',
        'pin' => [25, 45],
        'more_info' => [
            'en' => "Look for the sixteen teeth around the rim. Each tooth met a tooth on the next gear to pass the motion along.",
            'es' => "Fíjese en los dieciséis dientes del borde. Cada diente encajaba con uno del engranaje siguiente para transmitir el movimiento.",
        ],
        'suggestions' => [
            'en' => "What was the sugar mill used for?\nHow did the gear wheel work?\nWhat was made from the cane juice?",
            'es' => "¿Para qué servía el molino azucarero?\n¿Cómo funcionaba la rueda dentada?\n¿Qué se obtenía del jugo de caña?",
        ],
        'knowledge' => [
            'en' => "The gear wheel is made of cast iron and has sixteen teeth. This is a demonstration piece, not a real museum object.",
            'es' => "La rueda dentada es de hierro fundido y tiene dieciséis dientes. Es una pieza de demostración, no un objeto real del museo.",
        ],
        'text' => [
            'en' => ['Sugar Mill Gear Wheel', "This cast-iron gear wheel is the kind used inside a wind-powered sugar mill. As the sails turned, gears like this one passed the motion down to heavy rollers that crushed sugar cane and squeezed out its juice.\n\nThe juice was then boiled down in a nearby boiling house to make sugar and molasses."],
            'es' => ['Rueda dentada de molino azucarero', "Esta rueda dentada de hierro fundido es del tipo que se usaba dentro de un molino azucarero de viento. Al girar las aspas, engranajes como este transmitían el movimiento a pesados rodillos que trituraban la caña de azúcar y extraían su jugo.\n\nDespués, el jugo se hervía en una casa de calderas cercana para producir azúcar y melaza."],
        ],
        'media' => [
            ['gear.mp4', 'video', 'video/mp4', null, ''],
            ['gear.jpg', 'image', 'image/jpeg', null, ''],
        ],
        'quiz' => [
            ['single', 10,
                ['en' => 'What powered the mill this gear came from?', 'es' => '¿Qué impulsaba el molino del que proviene este engranaje?'],
                [
                    [true,  ['en' => 'Wind', 'es' => 'El viento']],
                    [false, ['en' => 'Steam', 'es' => 'El vapor']],
                    [false, ['en' => 'A river', 'es' => 'Un río']],
                    [false, ['en' => 'Electricity', 'es' => 'La electricidad']],
                ]],
            ['multiple', 20,
                ['en' => 'Which products were made from the boiled cane juice?', 'es' => '¿Qué productos se obtenían del jugo de caña hervido?'],
                [
                    [true,  ['en' => 'Sugar', 'es' => 'Azúcar']],
                    [true,  ['en' => 'Molasses', 'es' => 'Melaza']],
                    [false, ['en' => 'Salt', 'es' => 'Sal']],
                    [false, ['en' => 'Flour', 'es' => 'Harina']],
                ]],
        ],
    ],
    [
        'location' => 'Demo gallery · Stop 2',
        'pin' => [70, 40],
        'suggestions' => [
            'en' => "How big was the real boat?\nHow many people sailed it?",
            'es' => "¿Qué tamaño tenía el barco real?\n¿Cuántas personas lo tripulaban?",
        ],
        'text' => [
            'en' => ['Fishing Boat Model', "This scale model shows a small wooden fishing boat of the kind used for day fishing close to shore. Boats like this were built by hand, with a single mast and a crew of two or three.\n\nThe model is built at a scale of 1 to 20, so every centimetre on the model stands for twenty centimetres on the real boat."],
            'es' => ['Maqueta de barco pesquero', "Esta maqueta a escala muestra un pequeño barco pesquero de madera, del tipo usado para la pesca diaria cerca de la costa. Barcos como este se construían a mano, con un solo mástil y una tripulación de dos o tres personas.\n\nLa maqueta está hecha a escala 1 a 20, de modo que cada centímetro de la maqueta equivale a veinte centímetros del barco real."],
        ],
        'media' => [
            ['boat.jpg', 'image', 'image/jpeg', null, ''],
        ],
        'quiz' => [
            ['single', 10,
                ['en' => 'What is the scale of this model?', 'es' => '¿Cuál es la escala de esta maqueta?'],
                [
                    [true,  ['en' => '1 to 20', 'es' => '1 a 20']],
                    [false, ['en' => '1 to 5', 'es' => '1 a 5']],
                    [false, ['en' => '1 to 100', 'es' => '1 a 100']],
                ]],
            ['single', 10,
                ['en' => 'How many masts does the boat have?', 'es' => '¿Cuántos mástiles tiene el barco?'],
                [
                    [true,  ['en' => 'One', 'es' => 'Uno']],
                    [false, ['en' => 'Two', 'es' => 'Dos']],
                    [false, ['en' => 'Three', 'es' => 'Tres']],
                ]],
        ],
    ],
    [
        'location' => 'Demo gallery · Stop 3',
        'pin' => [35, 78],
        'suggestions' => [
            'en' => "Why does the water stay cool?\nHow was the jar made?",
            'es' => "¿Por qué el agua se mantiene fresca?\n¿Cómo se hizo la jarra?",
        ],
        'text' => [
            'en' => ['Clay Water Jar', "Before refrigeration, households kept drinking water in unglazed clay jars like this one. The clay is slightly porous, so a little water seeps through the wall and evaporates from the surface. That evaporation carries heat away and keeps the water inside cool.\n\nThe jar was shaped by hand and fired in a kiln."],
            'es' => ['Jarra de barro para agua', "Antes de la refrigeración, en los hogares se guardaba el agua de beber en jarras de barro sin esmaltar como esta. El barro es ligeramente poroso, por lo que un poco de agua atraviesa la pared y se evapora en la superficie. Esa evaporación se lleva el calor y mantiene fresca el agua del interior.\n\nLa jarra se modeló a mano y se coció en un horno."],
        ],
        'media' => [
            ['jar.jpg', 'image', 'image/jpeg', null, ''],
        ],
        'quiz' => [
            ['single', 10,
                ['en' => 'Why does water stay cool in an unglazed clay jar?', 'es' => '¿Por qué el agua se mantiene fresca en una jarra de barro sin esmaltar?'],
                [
                    [true,  ['en' => 'Water evaporating from the surface carries heat away', 'es' => 'El agua que se evapora en la superficie se lleva el calor']],
                    [false, ['en' => 'The clay is painted white', 'es' => 'El barro está pintado de blanco']],
                    [false, ['en' => 'The jar is kept underground', 'es' => 'La jarra se guarda bajo tierra']],
                ]],
            ['single', 10,
                ['en' => 'How was the jar hardened after it was shaped?', 'es' => '¿Cómo se endureció la jarra después de modelarla?'],
                [
                    [true,  ['en' => 'It was fired in a kiln', 'es' => 'Se coció en un horno']],
                    [false, ['en' => 'It was left to freeze', 'es' => 'Se dejó congelar']],
                    [false, ['en' => 'It was coated in wax', 'es' => 'Se cubrió con cera']],
                ]],
        ],
    ],
];

$guideSuggestions = [
    'en' => "What can I see in this museum?\nWhich exhibit should I start with?\nWhere is the fishing boat model?",
    'es' => "¿Qué puedo ver en este museo?\n¿Por qué pieza debería empezar?\n¿Dónde está la maqueta del barco pesquero?",
];
$museumSettings = settings((int) $museum['id']);
foreach ($guideSuggestions as $language => $lines) {
    if (trim($museumSettings['guide_suggestions_' . $language] ?? '') === '') {
        settings_save((int) $museum['id'], ['guide_suggestions_' . $language => $lines]);
    }
}

// Demo exhibits from an earlier version are topped up with what newer
// versions add (map pins, suggested questions, extra text) and otherwise
// left as they are, so narration and edits are kept.
$existing = q(
    "SELECT e.id, e.map_x, t.title FROM exhibits e JOIN exhibit_translations t ON t.exhibit_id = e.id AND t.language = 'en'
      WHERE e.is_demo = 1 AND e.museum_id = ?",
    [$museum['id']]
)->fetchAll();
if ($existing) {
    $byTitle = [];
    foreach ($exhibits as $data) {
        $byTitle[$data['text']['en'][0]] = $data;
    }
    $updated = 0;
    foreach ($existing as $row) {
        $data = $byTitle[$row['title']] ?? null;
        if ($data === null) {
            continue;
        }
        if ($row['map_x'] === null && isset($data['pin'])) {
            q('UPDATE exhibits SET map_x = ?, map_y = ? WHERE id = ?', [$data['pin'][0], $data['pin'][1], $row['id']]);
            $updated++;
        }
        foreach (['more_info', 'suggestions'] as $field) {
            foreach ($data[$field] ?? [] as $language => $value) {
                $updated += q(
                    "UPDATE exhibit_translations SET {$field} = ? WHERE exhibit_id = ? AND language = ? AND ({$field} IS NULL OR {$field} = '')",
                    [$value, $row['id'], $language]
                )->rowCount();
            }
        }
    }
    echo "Demo exhibits are already present" . ($updated ? '; added map pins and suggested questions to them' : '') . ". Use --remove to delete them.\n";
    exit(0);
}

// New folders and files take the owner of the media folder, so the web
// server can manage them later from the admin.
$owner = fileowner(media_dir());
$group = filegroup(media_dir());
$own = function (string $path) use ($owner, $group): void {
    if (function_exists('posix_geteuid') && posix_geteuid() === 0) {
        chown($path, $owner);
        chgrp($path, $group);
    }
};

foreach ($exhibits as $position => $data) {
    q(
        "INSERT INTO exhibits (museum_id, code, location, sort_order, status, is_demo, map_x, map_y) VALUES (?, ?, ?, ?, 'published', 1, ?, ?)",
        [$museum['id'], new_exhibit_code(), $data['location'], $position + 1, $data['pin'][0] ?? null, $data['pin'][1] ?? null]
    );
    $exhibitId = (int) db()->lastInsertId();

    foreach ($data['text'] as $language => [$title, $description]) {
        q(
            'INSERT INTO exhibit_translations (exhibit_id, language, title, description, knowledge, more_info, suggestions) VALUES (?, ?, ?, ?, ?, ?, ?)',
            [
                $exhibitId, $language, $title, $description . "\n\n" . $sample[$language],
                $data['knowledge'][$language] ?? null, $data['more_info'][$language] ?? null, $data['suggestions'][$language] ?? null,
            ]
        );
    }

    $relativeDir = $museum['id'] . '/' . $exhibitId;
    $dir = media_dir() . '/' . $relativeDir;
    foreach ([dirname($dir), $dir] as $folder) {
        if (!is_dir($folder)) {
            mkdir($folder, 0775);
            $own($folder);
        }
    }
    foreach ($data['media'] as $order => [$file, $type, $mime, $language, $caption]) {
        $name = bin2hex(random_bytes(12)) . '.' . pathinfo($file, PATHINFO_EXTENSION);
        copy(DEMO_MEDIA . '/' . $file, $dir . '/' . $name);
        chmod($dir . '/' . $name, 0644);
        $own($dir . '/' . $name);
        q(
            'INSERT INTO media_assets (exhibit_id, type, language, caption, file_path, mime, size_bytes, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [$exhibitId, $type, $language, $caption, $relativeDir . '/' . $name, $mime, filesize($dir . '/' . $name), $order]
        );
    }

    foreach ($data['quiz'] as $order => [$type, $points, $prompts, $options]) {
        quiz_save_question($exhibitId, null, [
            'type'       => $type,
            'points'     => $points,
            'sort_order' => $order + 1,
            'prompts'    => $prompts,
            'options'    => array_map(fn ($option) => ['correct' => $option[0], 'labels' => $option[1]], $options),
        ]);
    }
    echo "Added demo exhibit: {$data['text']['en'][0]}\n";
}

echo "Done. Remove the demo exhibits later with: php bin/seed-demo.php --remove\n";
