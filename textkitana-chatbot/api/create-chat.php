<?php
declare(strict_types=1);

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/db.php';

kitana_require_post_with_csrf();

kitana_enforce_rate_limit('create_chat');

$db = kitana_db();
$title = 'New Chat';

$stmt = $db->prepare('INSERT INTO chats (title) VALUES (:title)');
$stmt->execute([':title' => $title]);
$chatId = (int) $db->lastInsertId();

kitana_json_response([
    'success' => true,
    'chat' => [
        'id' => $chatId,
        'title' => $title,
        'created_at' => date('c'),
        'updated_at' => date('c'),
    ],
]);
