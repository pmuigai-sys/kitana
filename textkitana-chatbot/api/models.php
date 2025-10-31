<?php
declare(strict_types=1);

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/ollama.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    kitana_require_post_with_csrf();
    $model = trim((string) ($_POST['model'] ?? ''));

    if ($model === '') {
        kitana_json_error('Model name cannot be empty.', 422);
    }

    kitana_set_setting('default_model', $model);

    kitana_json_response([
        'success' => true,
        'default_model' => $model,
    ]);
}

try {
    $models = kitana_ollama_list_models();
    $defaultModel = kitana_get_setting('default_model', KITANA_DEFAULT_MODEL);
    kitana_json_response([
        'success' => true,
        'default_model' => $defaultModel,
        'models' => array_map(static function (array $model): array {
            return [
                'name' => $model['name'] ?? '',
                'modified_at' => $model['modified_at'] ?? null,
                'size' => $model['size'] ?? null,
            ];
        }, $models),
    ]);
} catch (Throwable $e) {
    kitana_json_error('Unable to reach Ollama: ' . $e->getMessage(), 503);
}
