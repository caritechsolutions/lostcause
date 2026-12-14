<?php
// Stand-in for OpenAI, Anthropic and ElevenLabs, for testing without real
// keys or network access. It checks each request against the shape the
// provider's API documentation specifies and answers in the provider's
// response format.
//
//   php -S 127.0.0.1:9911 tests/mock-ai.php
//
// Then point config 'ai_endpoints' at it:
//   'openai'     => 'http://127.0.0.1:9911/openai/v1',
//   'anthropic'  => 'http://127.0.0.1:9911/anthropic/v1',
//   'elevenlabs' => 'http://127.0.0.1:9911/eleven',
// and use the keys test-openai, test-anthropic, test-eleven.

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$method = $_SERVER['REQUEST_METHOD'];
$json = json_decode(file_get_contents('php://input'), true) ?: [];
$mp3 = file_get_contents(__DIR__ . '/../public/assets/silence.mp3');

function out(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}
function need(bool $condition, string $message, callable $fail): void
{
    if (!$condition) {
        $fail($message);
    }
}
function audio(string $bytes): never
{
    header('Content-Type: audio/mpeg');
    echo $bytes;
    exit;
}

// ---------------------------------------------------------------- OpenAI
if (str_starts_with($path, '/openai/v1')) {
    $fail = fn (string $m, int $status = 400) => out(['error' => ['message' => $m, 'type' => 'invalid_request_error']], $status);
    if (($_SERVER['HTTP_AUTHORIZATION'] ?? '') !== 'Bearer test-openai') {
        $fail('Incorrect API key provided.', 401);
    }
    $route = substr($path, strlen('/openai/v1'));
    if ($method === 'GET' && $route === '/models') {
        out(['object' => 'list', 'data' => [['id' => 'mock-chat-large'], ['id' => 'mock-chat-small'], ['id' => 'gpt-4o-mini-tts']]]);
    }
    if ($method === 'POST' && $route === '/chat/completions') {
        need(is_string($json['model'] ?? null) && $json['model'] !== '', 'you must provide a model parameter', $fail);
        need(is_array($json['messages'] ?? null) && $json['messages'], 'messages is required', $fail);
        foreach ($json['messages'] as $message) {
            need(in_array($message['role'] ?? '', ['system', 'user', 'assistant'], true) && is_string($message['content'] ?? null), 'invalid message', $fail);
        }
        need($json['messages'][0]['role'] === 'system', 'expected a system message first', $fail);
        $last = end($json['messages']);
        $grounded = str_contains($json['messages'][0]['content'], 'APPROVED MATERIAL') ? 'grounded' : 'plain';
        out(['choices' => [['index' => 0, 'message' => ['role' => 'assistant', 'content' => "MOCK-OPENAI[{$grounded}," . count($json['messages']) . " msgs] {$last['content']}"]]]]);
    }
    if ($method === 'POST' && $route === '/audio/speech') {
        need(isset($json['model'], $json['voice'], $json['input']) && $json['input'] !== '', 'model, voice and input are required', $fail);
        audio($mp3 . str_repeat("\0", 400));
    }
    if ($method === 'POST' && $route === '/audio/transcriptions') {
        need(isset($_POST['model']) && isset($_FILES['file']) && $_FILES['file']['size'] > 0, 'file and model are required', $fail);
        out(['text' => 'What is this exhibit made of?']);
    }
    $fail('Unknown request URL', 404);
}

// ------------------------------------------------------------- Anthropic
if (str_starts_with($path, '/anthropic/v1')) {
    $fail = fn (string $m, int $status = 400) => out(['type' => 'error', 'error' => ['type' => 'invalid_request_error', 'message' => $m]], $status);
    if (($_SERVER['HTTP_X_API_KEY'] ?? '') !== 'test-anthropic') {
        $fail('invalid x-api-key', 401);
    }
    need(($_SERVER['HTTP_ANTHROPIC_VERSION'] ?? '') === '2023-06-01', 'anthropic-version header is required', $fail);
    $route = substr($path, strlen('/anthropic/v1'));
    if ($method === 'GET' && $route === '/models') {
        out(['data' => [['id' => 'mock-claude', 'display_name' => 'Mock Claude']], 'has_more' => false]);
    }
    if ($method === 'POST' && $route === '/messages') {
        need(isset($json['model'], $json['max_tokens']) && is_array($json['messages'] ?? null), 'model, max_tokens and messages are required', $fail);
        need($json['messages'][0]['role'] === 'user', 'first message must use the user role', $fail);
        foreach ($json['messages'] as $message) {
            need(in_array($message['role'], ['user', 'assistant'], true), 'messages may only use user and assistant roles', $fail);
        }
        $last = end($json['messages']);
        out(['type' => 'message', 'role' => 'assistant', 'content' => [['type' => 'text', 'text' => "MOCK-ANTHROPIC {$last['content']}"]]]);
    }
    $fail('Not found', 404);
}

// ------------------------------------------------------------ ElevenLabs
if (str_starts_with($path, '/eleven')) {
    $fail = fn (string $m, int $status = 422) => out(['detail' => ['status' => 'error', 'message' => $m]], $status);
    if (($_SERVER['HTTP_XI_API_KEY'] ?? '') !== 'test-eleven') {
        $fail('Invalid API key', 401);
    }
    $route = substr($path, strlen('/eleven'));
    if ($method === 'GET' && $route === '/v1/models') {
        out([
            ['model_id' => 'eleven_multilingual_v2', 'name' => 'Eleven Multilingual v2', 'can_do_text_to_speech' => true],
            ['model_id' => 'eleven_english_sts_v2', 'name' => 'Speech to speech', 'can_do_text_to_speech' => false],
        ]);
    }
    if ($method === 'GET' && $route === '/v2/voices') {
        need((int) ($_GET['page_size'] ?? 10) <= 100, 'page_size must be 100 or less', $fail);
        if (($_GET['next_page_token'] ?? '') === '') {
            out(['voices' => [['voice_id' => 'voiceAAA', 'name' => 'Rachel'], ['voice_id' => 'voiceBBB', 'name' => 'Antonio']], 'has_more' => true, 'next_page_token' => 'page2']);
        }
        out(['voices' => [['voice_id' => 'voiceCCC', 'name' => 'Custom Bajan Voice']], 'has_more' => false, 'next_page_token' => null]);
    }
    if ($method === 'POST' && preg_match('#^/v1/text-to-speech/([A-Za-z0-9]+)$#', $route, $m)) {
        need(in_array($m[1], ['voiceAAA', 'voiceBBB', 'voiceCCC'], true), 'voice_not_found', $fail);
        need(is_string($json['text'] ?? null) && $json['text'] !== '', 'text is required', $fail);
        need(($_GET['output_format'] ?? '') === 'mp3_44100_128', 'unexpected output_format', $fail);
        audio($mp3 . str_repeat("\0", strlen($json['text'])));
    }
    if ($method === 'POST' && $route === '/v1/speech-to-text') {
        need(($_POST['model_id'] ?? '') !== '' && isset($_FILES['file']) && $_FILES['file']['size'] > 0, 'model_id and file are required', $fail);
        out(['language_code' => $_POST['language_code'] ?? 'en', 'text' => '¿De qué está hecha esta pieza?']);
    }
    $fail('Not found', 404);
}

out(['error' => 'unknown mock route'], 404);
