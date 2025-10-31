<?php
declare(strict_types=1);

require_once __DIR__ . '/../config.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

/**
 * Basic HTML-safe sanitisation for user generated content.
 */
function kitana_sanitize_text(string $text): string
{
    $clean = trim($text);
    return htmlspecialchars($clean, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Retrieve or generate the CSRF token stored in the current session.
 */
function kitana_csrf_token(): string
{
    if (empty($_SESSION['kitana_csrf'])) {
        $_SESSION['kitana_csrf'] = bin2hex(random_bytes(KITANA_CSRF_BYTES));
    }

    return $_SESSION['kitana_csrf'];
}

/**
 * Validates that the provided token matches the session token.
 */
function kitana_validate_csrf(string $token): bool
{
    $sessionToken = $_SESSION['kitana_csrf'] ?? '';
    return $sessionToken !== '' && hash_equals($sessionToken, $token);
}

/**
 * Enforces a lightweight per-session rate limit to prevent abuse.
 */
function kitana_enforce_rate_limit(string $bucket): void
{
    $now = microtime(true);
    $sessionKey = 'kitana_rate_' . $bucket;
    $history = $_SESSION[$sessionKey] ?? [];

    // Remove entries older than 60 seconds.
    $history = array_filter($history, static fn (float $timestamp) => ($now - $timestamp) <= 60.0);

    if (!empty($history)) {
        $last = max($history);
        if (($now - $last) < KITANA_RATE_LIMIT_SECONDS) {
            kitana_json_error('Please wait before sending another message.', 429);
        }
    }

    if (count($history) >= KITANA_RATE_LIMIT_MAX_PER_MINUTE) {
        kitana_json_error('You have reached the rate limit. Please slow down.', 429);
    }

    $history[] = $now;
    $_SESSION[$sessionKey] = $history;
}

/**
 * Sends a JSON response and terminates execution.
 */
function kitana_json_response(array $payload, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/**
 * Convenience helper to send a JSON error response.
 */
function kitana_json_error(string $message, int $status = 400, array $extra = []): void
{
    $body = array_merge(['success' => false, 'error' => $message], $extra);
    kitana_json_response($body, $status);
}

/**
 * Validates that the incoming request is a POST with a matching CSRF token.
 */
function kitana_require_post_with_csrf(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        kitana_json_error('Invalid request method.', 405);
    }

    $token = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_KITANA_CSRF'] ?? '');
    if (!is_string($token) || !kitana_validate_csrf($token)) {
        kitana_json_error('Invalid CSRF token.', 403);
    }
}

/**
 * Generates a chat title from the first user message.
 */
function kitana_generate_chat_title(string $message): string
{
    $title = trim(preg_replace('/\s+/', ' ', $message));
    $title = mb_substr($title, 0, 60);
    return $title !== '' ? $title : 'New Chat';
}

/**
 * Creates a short preview snippet for conversations lists.
 */
function kitana_message_preview(string $content, int $limit = 80): string
{
    $clean = trim(preg_replace('/\s+/', ' ', $content));
    if (mb_strlen($clean) <= $limit) {
        return $clean;
    }

    $sliceLength = max(0, $limit - 3);
    return mb_substr($clean, 0, $sliceLength) . '...';
}

