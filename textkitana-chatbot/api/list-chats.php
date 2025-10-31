<?php
declare(strict_types=1);

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/db.php';

$db = kitana_db();

$stmt = $db->query('SELECT id, title, created_at, updated_at,
    (SELECT content FROM messages WHERE chat_id = chats.id ORDER BY created_at DESC, id DESC LIMIT 1) AS last_message
    FROM chats
    ORDER BY datetime(updated_at) DESC');

$chats = [];
foreach ($stmt->fetchAll() as $row) {
    $preview = $row['last_message'] !== null ? kitana_message_preview((string) $row['last_message']) : '';
    $chats[] = [
        'id' => (int) $row['id'],
        'title' => $row['title'],
        'created_at' => $row['created_at'],
        'updated_at' => $row['updated_at'],
        'last_message' => $preview,
    ];
}

kitana_json_response([
    'success' => true,
    'chats' => $chats,
]);
