<?php
declare(strict_types=1);

/**
 * Global configuration for Kitana offline chatbot.
 */

// Base path of the Kitana application.
define('KITANA_BASE_PATH', __DIR__);

// SQLite database path.
define('KITANA_DB_PATH', KITANA_BASE_PATH . '/db/kitana.db');

// Ollama REST endpoint (must be reachable locally).
define('OLLAMA_HOST', 'http://localhost:11434');

// Default LLM model to use when nothing else is selected.
define('KITANA_DEFAULT_MODEL', 'llama3.2');

// Rate limiting configuration (per session).
define('KITANA_RATE_LIMIT_SECONDS', 2);          // Minimum seconds between chat submissions.
define('KITANA_RATE_LIMIT_MAX_PER_MINUTE', 30);  // Maximum messages per rolling minute.

// CSRF token length in bytes (before hex encoding).
define('KITANA_CSRF_BYTES', 32);

// Set a deterministic timezone for timestamps.
date_default_timezone_set('UTC');

