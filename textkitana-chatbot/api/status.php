<?php
declare(strict_types=1);

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/ollama.php';

$defaultModel = kitana_get_setting('default_model', KITANA_DEFAULT_MODEL);

$online = kitana_ollama_is_online();

kitana_json_response([
    'success' => true,
    'ollama_online' => $online,
    'default_model' => $defaultModel,
]);
