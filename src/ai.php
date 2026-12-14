<?php
declare(strict_types=1);

// AI providers. Three jobs, each with interchangeable providers:
//
//   chat        answer a visitor's question      OpenAI, Anthropic, or any
//                                                OpenAI-compatible endpoint
//   speech      turn text into spoken audio      ElevenLabs, OpenAI
//   transcribe  turn a spoken question to text   ElevenLabs, OpenAI
//
// To add a provider, add it to AI_PROVIDERS and add a case to each
// function it supports. Keys and choices are stored per museum in the
// settings table and edited in Admin > AI.

const AI_PROVIDERS = [
    'openai'     => ['name' => 'OpenAI',                      'jobs' => ['chat', 'speech', 'transcribe']],
    'anthropic'  => ['name' => 'Anthropic (Claude)',          'jobs' => ['chat']],
    'elevenlabs' => ['name' => 'ElevenLabs',                  'jobs' => ['speech', 'transcribe']],
    'custom'     => ['name' => 'Custom (OpenAI-compatible)',  'jobs' => ['chat']],
];

const AI_DEFAULT_MODELS = [
    'speech'     => ['elevenlabs' => 'eleven_multilingual_v2', 'openai' => 'gpt-4o-mini-tts'],
    'transcribe' => ['elevenlabs' => 'scribe_v2',              'openai' => 'gpt-4o-mini-transcribe'],
];

const AI_SPEECH_MAX_CHARS = 5000;

class AiException extends RuntimeException
{
}

// ------------------------------------------------------------- settings ---

/** All settings for a museum as name => value. */
function settings(int $museumId, bool $refresh = false): array
{
    static $cache = [];
    if ($refresh || !isset($cache[$museumId])) {
        $cache[$museumId] = q('SELECT name, value FROM settings WHERE museum_id = ?', [$museumId])->fetchAll(PDO::FETCH_KEY_PAIR);
    }
    return $cache[$museumId];
}

function settings_save(int $museumId, array $values): void
{
    foreach ($values as $name => $value) {
        q(
            'INSERT INTO settings (museum_id, name, value) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE value = VALUES(value)',
            [$museumId, $name, (string) $value]
        );
    }
    settings($museumId, true);
}

/** Providers able to do a job that also have an API key saved. */
function ai_ready_providers(array $s, string $job): array
{
    $ready = [];
    foreach (AI_PROVIDERS as $id => $provider) {
        $hasKey = ($s[$id . '_key'] ?? '') !== '' || ($id === 'custom' && ($s['custom_url'] ?? '') !== '');
        if (in_array($job, $provider['jobs'], true) && $hasKey) {
            $ready[$id] = $provider['name'];
        }
    }
    return $ready;
}

/** The provider chosen for a job, or '' when none is usable. */
function ai_provider(array $s, string $job): string
{
    $chosen = $s[$job . '_provider'] ?? '';
    return isset(ai_ready_providers($s, $job)[$chosen]) ? $chosen : '';
}

function ai_model(array $s, string $job, string $provider): string
{
    $model = trim($s[$job . '_model'] ?? '');
    return $model !== '' ? $model : (AI_DEFAULT_MODELS[$job][$provider] ?? '');
}

// ----------------------------------------------------------------- HTTP ---

function ai_base_url(string $provider, array $s): string
{
    if ($provider === 'custom') {
        return rtrim($s['custom_url'] ?? '', '/');
    }
    $defaults = [
        'openai'     => 'https://api.openai.com/v1',
        'anthropic'  => 'https://api.anthropic.com/v1',
        'elevenlabs' => 'https://api.elevenlabs.io',
    ];
    return rtrim(config('ai_endpoints', [])[$provider] ?? $defaults[$provider], '/');
}

function ai_headers(string $provider, array $s): array
{
    $key = $s[$provider . '_key'] ?? '';
    return match ($provider) {
        'anthropic'  => ['x-api-key: ' . $key, 'anthropic-version: 2023-06-01'],
        'elevenlabs' => ['xi-api-key: ' . $key],
        default      => $key !== '' ? ['Authorization: Bearer ' . $key] : [],
    };
}

/**
 * One HTTP call to a provider. $body: array = JSON, ['multipart' => [...]]
 * = form upload, null = no body. Returns the raw response body; throws
 * AiException with the provider's own error message on failure.
 */
function ai_request(string $provider, array $s, string $method, string $path, ?array $body = null, int $timeout = 60): string
{
    $headers = ai_headers($provider, $s);
    $curl = curl_init(ai_base_url($provider, $s) . $path);
    curl_setopt_array($curl, [
        CURLOPT_CUSTOMREQUEST  => $method,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT        => $timeout,
        CURLOPT_FOLLOWLOCATION => false,
    ]);
    if (isset($body['multipart'])) {
        curl_setopt($curl, CURLOPT_POSTFIELDS, $body['multipart']);
    } elseif ($body !== null) {
        $headers[] = 'Content-Type: application/json';
        curl_setopt($curl, CURLOPT_POSTFIELDS, json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }
    curl_setopt($curl, CURLOPT_HTTPHEADER, $headers);

    $response = curl_exec($curl);
    $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    $error = curl_error($curl);
    curl_close($curl);

    $name = AI_PROVIDERS[$provider]['name'];
    if ($response === false) {
        throw new AiException("Could not reach {$name}: {$error}");
    }
    if ($status < 200 || $status >= 300) {
        throw new AiException("{$name} returned an error ({$status}): " . ai_error_message((string) $response));
    }
    return (string) $response;
}

/** Pulls the human-readable message out of a provider's error body. */
function ai_error_message(string $body): string
{
    $data = json_decode($body, true);
    $message = $data['error']['message'] ?? $data['detail']['message'] ?? $data['detail'] ?? $data['error'] ?? $data['message'] ?? null;
    if (is_array($message)) {
        $message = json_encode($message);
    }
    return mb_substr(trim((string) ($message ?? $body)) ?: 'no details given', 0, 300);
}

function ai_json(string $response, string $provider): array
{
    $data = json_decode($response, true);
    if (!is_array($data)) {
        throw new AiException(AI_PROVIDERS[$provider]['name'] . ' sent a reply that could not be read.');
    }
    return $data;
}

// ----------------------------------------------------------------- chat ---

/**
 * Answers from the chat provider. $messages is a list of
 * ['role' => 'user'|'assistant', 'content' => string].
 */
function ai_chat(array $s, string $system, array $messages): string
{
    $provider = ai_provider($s, 'chat');
    $model = ai_model($s, 'chat', $provider);
    if ($provider === '' || $model === '') {
        throw new AiException('No answer provider and model are set up in Admin > AI.');
    }

    if ($provider === 'anthropic') {
        $data = ai_json(ai_request($provider, $s, 'POST', '/messages', [
            'model'      => $model,
            'max_tokens' => 600,
            'system'     => $system,
            'messages'   => $messages,
        ]), $provider);
        $text = '';
        foreach ($data['content'] ?? [] as $block) {
            if (($block['type'] ?? '') === 'text') {
                $text .= $block['text'];
            }
        }
    } else {
        // OpenAI and OpenAI-compatible endpoints. Only the universally
        // accepted fields are sent; answer length is set in the instructions.
        $data = ai_json(ai_request($provider, $s, 'POST', '/chat/completions', [
            'model'    => $model,
            'messages' => array_merge([['role' => 'system', 'content' => $system]], $messages),
        ]), $provider);
        $text = (string) ($data['choices'][0]['message']['content'] ?? '');
    }

    $text = trim($text);
    if ($text === '') {
        throw new AiException(AI_PROVIDERS[$provider]['name'] . ' returned an empty answer.');
    }
    return $text;
}

// --------------------------------------------------------------- speech ---

/** The voice to use for a language: its own setting, else the default voice. */
function ai_voice(array $s, string $language): string
{
    $voice = trim($s['speech_voice_' . $language] ?? '');
    return $voice !== '' ? $voice : trim($s['speech_voice'] ?? '');
}

/** Spoken audio (MP3 bytes) for a piece of text. */
function ai_speak(array $s, string $text, string $language): string
{
    $provider = ai_provider($s, 'speech');
    if ($provider === '') {
        throw new AiException('No voice provider is set up in Admin > AI.');
    }
    $text = trim($text);
    if ($text === '') {
        throw new AiException('There is no text to speak.');
    }
    if (mb_strlen($text) > AI_SPEECH_MAX_CHARS) {
        throw new AiException('The text is longer than ' . AI_SPEECH_MAX_CHARS . ' characters. Shorten it and try again.');
    }
    $model = ai_model($s, 'speech', $provider);
    $voice = ai_voice($s, $language);

    if ($provider === 'elevenlabs') {
        if ($voice === '') {
            throw new AiException('Choose an ElevenLabs voice in Admin > AI.');
        }
        $audio = ai_request($provider, $s, 'POST', '/v1/text-to-speech/' . rawurlencode($voice) . '?output_format=mp3_44100_128', [
            'text'     => $text,
            'model_id' => $model,
        ], 120);
    } else {
        $audio = ai_request($provider, $s, 'POST', '/audio/speech', [
            'model'           => $model,
            'voice'           => $voice !== '' ? $voice : 'alloy',
            'input'           => $text,
            'response_format' => 'mp3',
        ], 120);
    }

    if (strlen($audio) < 100) {
        throw new AiException(AI_PROVIDERS[$provider]['name'] . ' returned no audio.');
    }
    return $audio;
}

// ----------------------------------------------------------- transcribe ---

/** The words spoken in an audio file. */
function ai_transcribe(array $s, string $path, string $mime, string $language): string
{
    $provider = ai_provider($s, 'transcribe');
    if ($provider === '') {
        throw new AiException('No speech-input provider is set up in Admin > AI.');
    }
    $model = ai_model($s, 'transcribe', $provider);
    $extension = match (true) {
        str_contains($mime, 'webm') => 'webm',
        str_contains($mime, 'mp4'), str_contains($mime, 'm4a') => 'mp4',
        str_contains($mime, 'ogg')  => 'ogg',
        str_contains($mime, 'wav')  => 'wav',
        default                     => 'mp3',
    };
    $file = new CURLFile($path, $mime, 'question.' . $extension);

    if ($provider === 'elevenlabs') {
        $response = ai_request($provider, $s, 'POST', '/v1/speech-to-text', ['multipart' => [
            'model_id'      => $model,
            'language_code' => $language,
            'file'          => $file,
        ]]);
    } else {
        $response = ai_request($provider, $s, 'POST', '/audio/transcriptions', ['multipart' => [
            'model'    => $model,
            'language' => $language,
            'file'     => $file,
        ]]);
    }
    return trim((string) (ai_json($response, $provider)['text'] ?? ''));
}

// ------------------------------------------------- models and voices ---

/** Model ids a provider offers, for the pick-lists in the admin. */
function ai_models(array $s, string $provider, string $job): array
{
    if ($provider === 'elevenlabs') {
        if ($job !== 'speech') {
            return ['scribe_v2', 'scribe_v1'];
        }
        $models = [];
        foreach (ai_json(ai_request($provider, $s, 'GET', '/v1/models', null, 30), $provider) as $model) {
            if (!empty($model['can_do_text_to_speech']) && isset($model['model_id'])) {
                $models[] = $model['model_id'];
            }
        }
        return $models;
    }
    $data = ai_json(ai_request($provider, $s, 'GET', '/models', null, 30), $provider);
    $ids = array_values(array_filter(array_map(fn ($model) => $model['id'] ?? null, $data['data'] ?? [])));
    sort($ids);
    return $ids;
}

/** ElevenLabs voices in the account as voice_id => name. */
function ai_voices(array $s): array
{
    $voices = [];
    $token = null;
    for ($page = 0; $page < 5; $page++) {
        $query = '?page_size=100' . ($token ? '&next_page_token=' . rawurlencode($token) : '');
        $data = ai_json(ai_request('elevenlabs', $s, 'GET', '/v2/voices' . $query, null, 30), 'elevenlabs');
        foreach ($data['voices'] ?? [] as $voice) {
            if (isset($voice['voice_id'], $voice['name'])) {
                $voices[$voice['voice_id']] = $voice['name'];
            }
        }
        $token = $data['next_page_token'] ?? null;
        if (empty($data['has_more']) || !$token) {
            break;
        }
    }
    asort($voices);
    return $voices;
}
