<?php
declare(strict_types=1);

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/db.php';

$chatId = filter_input(INPUT_GET, 'chat_id', FILTER_VALIDATE_INT);
if (!$chatId) {
    kitana_json_error('Invalid chat id.', 400);
}

$db = kitana_db();
$chatStmt = $db->prepare('SELECT id, title, created_at, updated_at FROM chats WHERE id = :id LIMIT 1');
$chatStmt->execute([':id' => $chatId]);
$chat = $chatStmt->fetch();

if (!$chat) {
    kitana_json_error('Chat not found.', 404);
}

$msgStmt = $db->prepare('SELECT id, role, content, model, created_at FROM messages WHERE chat_id = :id ORDER BY created_at ASC, id ASC');
$msgStmt->execute([':id' => $chatId]);
$messages = $msgStmt->fetchAll();

kitana_json_response([
    'success' => true,
    'chat' => [
        'id' => (int) $chat['id'],
        'title' => $chat['title'],
        'created_at' => $chat['created_at'],
        'updated_at' => $chat['updated_at'],
    ],
    'messages' => array_map(static function (array $message): array {
        return [
            'id' => (int) $message['id'],
            'role' => $message['role'],
            'content' => $message['content'],
            'model' => $message['model'],
            'created_at' => $message['created_at'],
        ];
    }, $messages),
]);
