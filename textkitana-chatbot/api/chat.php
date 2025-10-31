<?php
declare(strict_types=1);

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/ollama.php';

// Validate request and CSRF token.
kitana_require_post_with_csrf();
kitana_enforce_rate_limit('chat_stream');

$chatId = isset($_POST['chat_id']) ? (int) $_POST['chat_id'] : 0;
$message = trim((string) ($_POST['message'] ?? ''));
$model = trim((string) ($_POST['model'] ?? ''));

if ($chatId <= 0) {
    kitana_json_error('A valid chat_id must be provided.', 422);
}

if ($message === '') {
    kitana_json_error('Message content cannot be empty.', 422);
}

if ($model === '') {
    $model = kitana_get_setting('default_model', KITANA_DEFAULT_MODEL);
}

$db = kitana_db();

// Ensure chat exists.
$chatStmt = $db->prepare('SELECT id, title FROM chats WHERE id = :id LIMIT 1');
$chatStmt->execute([':id' => $chatId]);
$chat = $chatStmt->fetch();

if (!$chat) {
    kitana_json_error('Chat not found.', 404);
}

// Insert user message.
$insertUser = $db->prepare('INSERT INTO messages (chat_id, role, content, model) VALUES (:chat_id, :role, :content, :model)');
$insertUser->execute([
    ':chat_id' => $chatId,
    ':role' => 'user',
    ':content' => $message,
    ':model' => $model,
]);

// Update chat metadata (title + updated_at).
if ($chat['title'] === 'New Chat' || $chat['title'] === '') {
    $newTitle = kitana_generate_chat_title($message);
    $updateTitle = $db->prepare('UPDATE chats SET title = :title WHERE id = :id');
    $updateTitle->execute([
        ':title' => $newTitle,
        ':id' => $chatId,
    ]);
}

$db->prepare('UPDATE chats SET updated_at = CURRENT_TIMESTAMP WHERE id = :id')->execute([':id' => $chatId]);

// Build conversation history for Ollama.
$historyStmt = $db->prepare('SELECT role, content FROM messages WHERE chat_id = :id ORDER BY created_at ASC, id ASC');
$historyStmt->execute([':id' => $chatId]);
$history = $historyStmt->fetchAll();

$ollamaMessages = array_map(static function (array $row): array {
    return [
        'role' => $row['role'],
        'content' => $row['content'],
    ];
}, $history);

// Prepare streaming response headers.
header('Content-Type: application/x-ndjson');
header('Cache-Control: no-cache, no-transform');
header('X-Accel-Buffering: no');

// Ensure PHP flushes output as soon as possible.
while (ob_get_level() > 0) {
    ob_end_flush();
}
ob_implicit_flush(true);
ignore_user_abort(true);
set_time_limit(0);

// Release the session lock before streaming.
session_write_close();

$assistantContent = '';
$buffer = '';
$errorDuringStream = null;

$payload = [
    'model' => $model,
    'messages' => $ollamaMessages,
];

try {
    kitana_ollama_stream_chat($payload, function (string $chunk) use (&$assistantContent, &$buffer): void {
        echo $chunk;
        flush();

        $buffer .= $chunk;

        while (($newlinePos = strpos($buffer, "\n")) !== false) {
            $line = trim(substr($buffer, 0, $newlinePos));
            $buffer = substr($buffer, $newlinePos + 1) ?: '';

            if ($line === '') {
                continue;
            }

            $decoded = json_decode($line, true);
            if (isset($decoded['message']['content'])) {
                $assistantContent .= (string) $decoded['message']['content'];
            }
        }
    });
} catch (Throwable $e) {
    $errorDuringStream = $e->getMessage();
}

// Capture any remaining buffered JSON line.
$buffer = trim($buffer);
if ($buffer !== '') {
    $decoded = json_decode($buffer, true);
    if (isset($decoded['message']['content'])) {
        $assistantContent .= (string) $decoded['message']['content'];
    }
    if (isset($decoded['error'])) {
        $errorDuringStream = (string) $decoded['error'];
    }
}

if ($errorDuringStream !== null) {
    $errorPayload = json_encode([
        'success' => false,
        'error' => 'Ollama error: ' . $errorDuringStream,
        'done' => true,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    echo $errorPayload . "\n";
    flush();
    exit;
}

// Persist assistant response if we have one.
if ($assistantContent !== '') {
    $insertAssistant = $db->prepare('INSERT INTO messages (chat_id, role, content, model) VALUES (:chat_id, :role, :content, :model)');
    $insertAssistant->execute([
        ':chat_id' => $chatId,
        ':role' => 'assistant',
        ':content' => $assistantContent,
        ':model' => $model,
    ]);

    $db->prepare('UPDATE chats SET updated_at = CURRENT_TIMESTAMP WHERE id = :id')->execute([':id' => $chatId]);
}

// Ensure the client receives a completed flag if Ollama did not provide one.
echo json_encode([
    'success' => true,
    'done' => true,
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n";
flush();

