<?php
declare(strict_types=1);

require_once __DIR__ . '/../config.php';

/**
 * Build a fully-qualified Ollama URL from the configured host.
 */
function kitana_ollama_url(string $path): string
{
    return rtrim(OLLAMA_HOST, '/') . $path;
}

/**
 * Performs a simple GET request against the Ollama API.
 */
function kitana_ollama_get(string $path): array
{
    $ch = curl_init(kitana_ollama_url($path));
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_HTTPHEADER => ['Accept: application/json'],
    ]);

    $response = curl_exec($ch);
    if ($response === false) {
        $error = curl_error($ch);
        curl_close($ch);
        throw new RuntimeException('Failed to reach Ollama: ' . $error);
    }

    $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);

    if ($status >= 400) {
        throw new RuntimeException('Ollama returned HTTP ' . $status);
    }

    $decoded = json_decode($response, true);
    if (!is_array($decoded)) {
        throw new RuntimeException('Unexpected response from Ollama.');
    }

    return $decoded;
}

/**
 * Queries the list of locally-available Ollama models.
 */
function kitana_ollama_list_models(): array
{
    $payload = kitana_ollama_get('/api/tags');
    return $payload['models'] ?? [];
}

/**
 * Checks whether the Ollama daemon is reachable.
 */
function kitana_ollama_is_online(): bool
{
    try {
        kitana_ollama_get('/api/tags');
        return true;
    } catch (Throwable $e) {
        return false;
    }
}

/**
 * Streams chat completions from Ollama, forwarding chunks to $onChunk.
 * The callback receives the raw chunk string as produced by Ollama.
 */
function kitana_ollama_stream_chat(array $payload, callable $onChunk): void
{
    $payload['stream'] = true;
    $jsonPayload = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

    if ($jsonPayload === false) {
        throw new RuntimeException('Unable to encode payload for Ollama.');
    }

    $endpoint = kitana_ollama_url('/api/chat');
    $ch = curl_init($endpoint);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Accept: application/json'],
        CURLOPT_POSTFIELDS => $jsonPayload,
        CURLOPT_RETURNTRANSFER => false,
        CURLOPT_WRITEFUNCTION => static function ($curl, string $chunk) use ($onChunk): int {
            $onChunk($chunk);
            return strlen($chunk);
        },
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 0, // wait indefinitely during streaming
        CURLOPT_HEADER => false,
    ]);

    $result = curl_exec($ch);
    if ($result === false) {
        $error = curl_error($ch);
        curl_close($ch);
        throw new RuntimeException('Ollama streaming failed: ' . $error);
    }

    $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);

    if ($status >= 400) {
        throw new RuntimeException('Ollama returned HTTP ' . $status);
    }
}

