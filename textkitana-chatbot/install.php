<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/db.php';

$errors = [];
$successMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $dbDir = dirname(KITANA_DB_PATH);
        if (!is_dir($dbDir) && !mkdir($dbDir, 0755, true) && !is_dir($dbDir)) {
            throw new RuntimeException('Unable to create database directory: ' . $dbDir);
        }

        if (!is_writable($dbDir)) {
            throw new RuntimeException('Database directory is not writable: ' . $dbDir);
        }

        $db = kitana_db();

        $db->exec('CREATE TABLE IF NOT EXISTS chats (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            title TEXT NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )');

        $db->exec('CREATE TABLE IF NOT EXISTS messages (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            chat_id INTEGER,
            role TEXT CHECK(role IN (''user'', ''assistant'')) NOT NULL,
            content TEXT NOT NULL,
            model TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (chat_id) REFERENCES chats (id) ON DELETE CASCADE
        )');

        $db->exec('CREATE TABLE IF NOT EXISTS settings (
            key TEXT PRIMARY KEY,
            value TEXT NOT NULL
        )');

        // Seed default model setting if empty.
        kitana_set_setting('default_model', KITANA_DEFAULT_MODEL);

        $successMessage = 'Database and tables are ready. You can now use Kitana!';
    } catch (Throwable $e) {
        $errors[] = $e->getMessage();
    }
}

$dbExists = file_exists(KITANA_DB_PATH);

?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kitana Installer</title>
    <style>
        body {
            font-family: system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            margin: 2rem;
            background: #111827;
            color: #f9fafb;
        }
        main {
            max-width: 640px;
            margin: 0 auto;
            background: rgba(17, 24, 39, 0.9);
            border-radius: 12px;
            padding: 2rem;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
            border: 1px solid rgba(255, 255, 255, 0.08);
        }
        h1 {
            margin-top: 0;
            font-size: 2rem;
        }
        button {
            background: #2563eb;
            color: #fff;
            border: none;
            padding: 0.8rem 1.2rem;
            font-size: 1rem;
            border-radius: 8px;
            cursor: pointer;
            transition: background 0.2s ease;
        }
        button:hover {
            background: #1d4ed8;
        }
        .status {
            margin: 1.5rem 0;
            padding: 1rem;
            border-radius: 8px;
        }
        .status.ok {
            background: rgba(16, 185, 129, 0.2);
            border: 1px solid rgba(16, 185, 129, 0.4);
            color: #6ee7b7;
        }
        .status.error {
            background: rgba(239, 68, 68, 0.2);
            border: 1px solid rgba(239, 68, 68, 0.35);
            color: #fca5a5;
        }
        ul {
            padding-left: 1.2rem;
        }
        a {
            color: #93c5fd;
        }
    </style>
</head>
<body>
<main>
    <h1>Kitana Installation</h1>
    <p>Use this utility to initialise the SQLite database used by the Kitana offline chatbot.</p>

    <?php if (!empty($errors)): ?>
        <div class="status error">
            <strong>Errors encountered:</strong>
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?= htmlspecialchars($error, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php elseif ($successMessage !== ''): ?>
        <div class="status ok">
            <?= htmlspecialchars($successMessage, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>
        </div>
    <?php endif; ?>

    <section>
        <h2>Current Status</h2>
        <p><strong>Database file:</strong> <?= htmlspecialchars(KITANA_DB_PATH, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></p>
        <p><strong>Exists:</strong> <?= $dbExists ? 'Yes' : 'No'; ?></p>
    </section>

    <form method="post">
        <button type="submit">Create / Update Database</button>
    </form>

    <p style="margin-top:2rem;">After installation, you can visit <a href="index.php">index.php</a> to start chatting.</p>
</main>
</body>
</html>
