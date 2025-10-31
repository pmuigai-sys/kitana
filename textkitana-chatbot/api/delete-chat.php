<?php
declare(strict_types=1);

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/db.php';

kitana_require_post_with_csrf();

$rawId = $_POST['chat_id'] ?? '';

$db = kitana_db();

if ($rawId === 'all') {
    $db->beginTransaction();
    $db->exec('DELETE FROM messages');
    $db->exec('DELETE FROM chats');
    $db->commit();

    kitana_json_response([
        'success' => true,
        'cleared' => true,
    ]);
}

$chatId = filter_var($rawId, FILTER_VALIDATE_INT);
if (!$chatId) {
    kitana_json_error('Invalid chat id supplied.', 400);
}

$stmt = $db->prepare('DELETE FROM chats WHERE id = :id');
$stmt->execute([':id' => $chatId]);

kitana_json_response([
    'success' => true,
    'deleted' => $stmt->rowCount() > 0,
]);
