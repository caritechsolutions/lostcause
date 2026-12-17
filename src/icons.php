<?php
declare(strict_types=1);

// Inline SVG icons for the visitor pages. Drawn for this project; they take
// the colour of the text around them.

const ICONS = [
    'back'       => '<path d="M15 5l-7 7 7 7"/>',
    'next'       => '<path d="M9 5l7 7-7 7"/>',
    'home'       => '<path d="M4 11l8-7 8 7v8a1 1 0 0 1-1 1h-4v-6h-6v6H5a1 1 0 0 1-1-1z"/>',
    'pin'        => '<path d="M12 21s-6-5.6-6-10.5a6 6 0 1 1 12 0C18 15.4 12 21 12 21z"/><circle cx="12" cy="10.5" r="2.2"/>',
    'scan'       => '<path d="M4 8V5a1 1 0 0 1 1-1h3M16 4h3a1 1 0 0 1 1 1v3M20 16v3a1 1 0 0 1-1 1h-3M8 20H5a1 1 0 0 1-1-1v-3"/>',
    'map'        => '<path d="M9 4L4 6v14l5-2 6 2 5-2V4l-5 2-6-2zM9 4v14M15 6v14"/>',
    'trophy'     => '<path d="M8 4h8v5a4 4 0 0 1-8 0V4zM8 6H5a3 3 0 0 0 3 4M16 6h3a3 3 0 0 1-3 4M12 13v4M8.5 20h7M10 17h4"/>',
    'headphones' => '<path d="M4 14v-2a8 8 0 0 1 16 0v2"/><rect x="3" y="13" width="4" height="7" rx="1.5"/><rect x="17" y="13" width="4" height="7" rx="1.5"/>',
    'mic'        => '<rect x="9" y="3" width="6" height="11" rx="3"/><path d="M6 11a6 6 0 0 0 12 0M12 17v4"/>',
    'send'       => '<path d="M5 12h13M13 6l6 6-6 6"/>',
    'user'       => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
    'chat'       => '<path d="M4 5h16v11H9l-5 4z"/>',
    'globe'      => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c3 3 3 15 0 18M12 3c-3 3-3 15 0 18"/>',
    'calendar'   => '<rect x="4" y="5" width="16" height="15" rx="2"/><path d="M4 10h16M8 3v4M16 3v4"/>',
    'signal'     => '<circle cx="12" cy="12" r="2.2"/><path d="M8 8a5.6 5.6 0 0 0 0 8M16 8a5.6 5.6 0 0 1 0 8M5 5a9.8 9.8 0 0 0 0 14M19 5a9.8 9.8 0 0 1 0 14"/>',
    'check'      => '<path d="M5 12.5l4.5 4.5L19 7.5"/>',
    'play'       => '<path d="M8 5v14l11-7z" fill="currentColor" stroke="none"/>',
    'pause'      => '<path d="M8 5v14M16 5v14" stroke-width="3"/>',
];

function icon(string $name, int $size = 24): string
{
    return '<svg class="icon" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor"'
        . ' stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . (ICONS[$name] ?? '') . '</svg>';
}

const FLAGS = [
    'en' => '<rect width="28" height="20" fill="#1f3f8f"/><path d="M0 0l28 20M28 0L0 20" stroke="#fff" stroke-width="4"/><path d="M0 0l28 20M28 0L0 20" stroke="#c8102e" stroke-width="1.6"/><path d="M14 0v20M0 10h28" stroke="#fff" stroke-width="6"/><path d="M14 0v20M0 10h28" stroke="#c8102e" stroke-width="3.4"/>',
    'es' => '<rect width="28" height="20" fill="#c60b1e"/><rect y="5" width="28" height="10" fill="#ffc400"/>',
    'fr' => '<rect width="28" height="20" fill="#fff"/><rect width="9.4" height="20" fill="#1f3f8f"/><rect x="18.6" width="9.4" height="20" fill="#e1000f"/>',
];

/** A small flag for a language button, or nothing for a language without one. */
function flag(string $language): string
{
    if (!isset(FLAGS[$language])) {
        return '';
    }
    return '<svg class="flag" width="34" height="24" viewBox="0 0 28 20" aria-hidden="true">' . FLAGS[$language] . '</svg>';
}
