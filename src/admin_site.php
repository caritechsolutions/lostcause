<?php
declare(strict_types=1);

// Admin pages for the visitor experience: branding, the museum map and
// visitor statistics.

const BRAND_IMAGE_TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
const BRAND_IMAGE_MAX_BYTES = 8 * 1024 * 1024;

/**
 * Stores an uploaded branding image and returns its path under the media
 * folder, or null when no file was sent. Throws RuntimeException with a
 * message for the admin when the file is unusable.
 */
function store_brand_image(array $museum, string $field): ?string
{
    $file = $_FILES[$field] ?? null;
    if (!is_array($file) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException(upload_error_message((int) $file['error']));
    }
    if ($file['size'] > BRAND_IMAGE_MAX_BYTES) {
        throw new RuntimeException('Images must be ' . human_size(BRAND_IMAGE_MAX_BYTES) . ' or smaller.');
    }
    $mime = (string) (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!isset(BRAND_IMAGE_TYPES[$mime])) {
        throw new RuntimeException('Use a JPG, PNG or WebP image.');
    }
    $relativeDir = $museum['id'] . '/brand';
    $dir = media_dir() . '/' . $relativeDir;
    if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
        throw new RuntimeException('The media folder is not writable. Check permissions on ' . media_dir() . '.');
    }
    $name = bin2hex(random_bytes(12)) . '.' . BRAND_IMAGE_TYPES[$mime];
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
        throw new RuntimeException('The server could not store the upload.');
    }
    chmod($dir . '/' . $name, 0644);
    return $relativeDir . '/' . $name;
}

function remove_brand_image(string $path): void
{
    if ($path !== '' && str_contains($path, '/brand/')) {
        @unlink(media_dir() . '/' . $path);
    }
}

/** Saves the branding part of the Settings form. Returns an error message or null. */
function save_branding(array $museum): ?string
{
    $s = settings((int) $museum['id']);
    $save = [];
    try {
        foreach (['logo_path' => 'logo', 'hero_welcome_path' => 'hero_welcome', 'hero_explore_path' => 'hero_explore'] as $setting => $field) {
            $new = store_brand_image($museum, $field);
            if ($new !== null || !empty($_POST[$field . '_remove'])) {
                remove_brand_image($s[$setting] ?? '');
                $save[$setting] = $new ?? '';
            }
        }
    } catch (RuntimeException $error) {
        return $error->getMessage();
    }
    foreach (['color_brand' => DEFAULT_BRAND_COLOR, 'color_accent' => DEFAULT_ACCENT_COLOR] as $setting => $default) {
        $save[$setting] = valid_color($_POST[$setting] ?? null, $default);
    }
    foreach (array_keys(museum_languages($museum)) as $language) {
        foreach (['tagline_welcome', 'tagline_explore'] as $setting) {
            $save[$setting . '_' . $language] = mb_substr(trim((string) ($_POST[$setting][$language] ?? '')), 0, 200);
        }
    }
    settings_save((int) $museum['id'], $save);
    return null;
}

// ----------------------------------------------------------------- map ---

function admin_map(): void
{
    $museum = current_museum();
    $exhibits = q(
        'SELECT e.id, e.status, e.map_x, e.map_y, t.title
           FROM exhibits e
           LEFT JOIN exhibit_translations t ON t.exhibit_id = e.id AND t.language = ?
          WHERE e.museum_id = ?
          ORDER BY e.sort_order, e.id',
        [$museum['default_language'], $museum['id']]
    )->fetchAll();
    render('admin/map', [
        'museum'   => $museum,
        'plan'     => brand($museum)['floorplan'],
        'custom'   => (settings((int) $museum['id'])['floorplan_path'] ?? '') !== '',
        'exhibits' => $exhibits,
        'nav'      => 'map',
    ]);
}

/** POST /admin/map: pin positions for every exhibit. */
function admin_map_save(): void
{
    $museum = current_museum();
    $xs = (array) ($_POST['x'] ?? []);
    $ys = (array) ($_POST['y'] ?? []);
    foreach (q('SELECT id FROM exhibits WHERE museum_id = ?', [$museum['id']])->fetchAll(PDO::FETCH_COLUMN) as $id) {
        $x = $xs[$id] ?? '';
        $y = $ys[$id] ?? '';
        if (is_numeric($x) && is_numeric($y)) {
            q('UPDATE exhibits SET map_x = ?, map_y = ? WHERE id = ?', [max(0, min(100, round((float) $x, 2))), max(0, min(100, round((float) $y, 2))), $id]);
        } else {
            q('UPDATE exhibits SET map_x = NULL, map_y = NULL WHERE id = ?', [$id]);
        }
    }
    flash('Map pins saved.');
    redirect('/admin/map');
}

/** POST /admin/map/plan: upload a floor plan, or go back to the placeholder. */
function admin_map_plan(): void
{
    $museum = current_museum();
    $s = settings((int) $museum['id']);
    if (!empty($_POST['use_placeholder'])) {
        remove_brand_image($s['floorplan_path'] ?? '');
        settings_save((int) $museum['id'], ['floorplan_path' => '', 'floorplan_width' => '', 'floorplan_height' => '']);
        flash('The placeholder floor plan is in use again.');
        redirect('/admin/map');
    }
    try {
        $path = store_brand_image($museum, 'plan');
    } catch (RuntimeException $error) {
        flash($error->getMessage(), 'error');
        redirect('/admin/map');
    }
    if ($path === null) {
        flash('Choose an image of the floor plan to upload.', 'error');
        redirect('/admin/map');
    }
    $size = @getimagesize(media_dir() . '/' . $path);
    if (!$size || $size[0] < 200 || $size[1] < 200) {
        remove_brand_image($path);
        flash('That image is too small to use as a floor plan. Use one at least 200 pixels wide and tall.', 'error');
        redirect('/admin/map');
    }
    remove_brand_image($s['floorplan_path'] ?? '');
    settings_save((int) $museum['id'], ['floorplan_path' => $path, 'floorplan_width' => (string) $size[0], 'floorplan_height' => (string) $size[1]]);
    flash('Floor plan uploaded. Check that the pins are still in the right places.');
    redirect('/admin/map');
}

// ------------------------------------------------------------ visitors ---

function admin_visitors(): void
{
    $museum = current_museum();
    $id = (int) $museum['id'];
    $count = fn (string $where) => (int) q("SELECT COUNT(*) FROM visitors WHERE museum_id = ? AND {$where}", [$id])->fetchColumn();
    $groups = fn (string $column) => q(
        "SELECT {$column} AS value, COUNT(*) AS total FROM visitors WHERE museum_id = ? AND {$column} IS NOT NULL GROUP BY {$column} ORDER BY total DESC",
        [$id]
    )->fetchAll(PDO::FETCH_KEY_PAIR);

    $countries = [];
    foreach (array_slice($groups('country'), 0, 20, true) as $code => $total) {
        $countries[country_name((string) $code, 'en')] = (int) $total;
    }
    $byAge = $groups('age_group');
    $ages = [];
    foreach (AGE_GROUPS as $value => [$labelKey, $range]) {
        if (isset($byAge[$value])) {
            $ages[t($labelKey) . ' (' . $range . ')'] = (int) $byAge[$value];
        }
    }
    $genders = [];
    foreach ($groups('gender') as $value => $total) {
        $genders[isset(GENDERS[$value]) ? t(GENDERS[$value]) : (string) $value] = (int) $total;
    }

    render('admin/visitors', [
        'museum'    => $museum,
        'totals'    => [
            'All visitors'        => $count('1 = 1'),
            'Today'               => $count('created_at >= CURDATE()'),
            'Last 7 days'         => $count('created_at >= (NOW() - INTERVAL 7 DAY)'),
            'Answered the profile' => $count('(country IS NOT NULL OR age_group IS NOT NULL OR gender IS NOT NULL)'),
        ],
        'countries' => $countries,
        'ages'      => $ages,
        'genders'   => $genders,
        'exhibits'  => q(
            'SELECT COALESCE(t.title, CONCAT("Exhibit ", e.id)) AS title, COUNT(v.visitor_id) AS total
               FROM exhibits e
               LEFT JOIN exhibit_translations t ON t.exhibit_id = e.id AND t.language = ?
               LEFT JOIN visitor_visits v ON v.exhibit_id = e.id
              WHERE e.museum_id = ?
              GROUP BY e.id, t.title ORDER BY total DESC, e.sort_order LIMIT 30',
            [$museum['default_language'], $id]
        )->fetchAll(PDO::FETCH_KEY_PAIR),
        'questions' => q(
            'SELECT g.question, g.answer, g.created_at, t.title
               FROM guide_messages g
               JOIN visitors v ON v.id = g.visitor_id
               LEFT JOIN exhibit_translations t ON t.exhibit_id = g.exhibit_id AND t.language = ?
              WHERE v.museum_id = ? ORDER BY g.id DESC LIMIT 25',
            [$museum['default_language'], $id]
        )->fetchAll(),
        'nav'       => 'visitors',
    ]);
}
