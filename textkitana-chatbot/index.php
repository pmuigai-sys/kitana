<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/db.php';

$csrfToken = kitana_csrf_token();
$defaultModel = kitana_get_setting('default_model', KITANA_DEFAULT_MODEL);

?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="kitana-csrf" content="<?= htmlspecialchars($csrfToken, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>">
    <meta name="kitana-default-model" content="<?= htmlspecialchars($defaultModel, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>">
    <title>Kitana - Offline AI Chatbot</title>
    <link rel="stylesheet" href="assets/css/style.css" media="all">
</head>
<body class="theme-auto">
<div id="app" class="app-shell">
    <aside class="sidebar" data-panel="conversations">
        <header class="sidebar__header">
            <div>
                <h1>Kitana</h1>
                <p class="subtitle">Offline AI Chatbot</p>
            </div>
            <button id="toggle-theme" class="icon-btn" aria-label="Toggle theme">
                <span class="icon">&#x1F317;</span>
            </button>
        </header>
        <div class="sidebar__actions">
            <button id="new-chat" class="action-btn">New Chat</button>
            <button id="open-settings" class="action-btn secondary">Settings</button>
        </div>
        <div class="sidebar__models">
            <label for="model-select">Model</label>
            <div class="model-select-wrapper">
                <select id="model-select"></select>
                <button id="refresh-models" class="icon-btn" aria-label="Refresh models">&#10227;</button>
            </div>
        </div>
        <nav class="conversation-list" id="chat-list" aria-label="Conversations"></nav>
    </aside>

    <main class="chat-panel" data-panel="chat">
        <header class="chat-header">
            <div>
                <h2 id="chat-title">Select or create a chat</h2>
                <p id="chat-updated" class="chat-updated">&nbsp;</p>
            </div>
            <div class="chat-actions">
                <button id="export-chat" class="icon-btn" title="Export chat as Markdown">&#x1F5D2;</button>
                <button id="clear-chat" class="icon-btn" title="Delete chat">&#x1F5D1;</button>
            </div>
        </header>

        <section id="chat-window" class="chat-window" aria-live="polite"></section>

        <div id="typing-indicator" class="typing hidden">
            <span class="dot"></span>
            <span class="dot"></span>
            <span class="dot"></span>
        </div>

        <form id="message-form" class="message-form" autocomplete="off">
            <textarea id="message-input" name="message" rows="2" placeholder="Type your message..." required></textarea>
            <div class="form-actions">
                <span id="message-status" class="message-status"></span>
                <button type="submit" id="send-message" class="send-btn">Send</button>
            </div>
        </form>
    </main>
</div>

<div id="settings-modal" class="modal hidden" role="dialog" aria-modal="true" aria-labelledby="settings-title">
    <div class="modal__content">
        <header class="modal__header">
            <h2 id="settings-title">Kitana Settings</h2>
            <button id="close-settings" class="icon-btn" aria-label="Close settings">&times;</button>
        </header>
        <div class="modal__body">
            <section>
                <h3>Ollama Status</h3>
                <p id="ollama-status">Checking...</p>
            </section>
            <section>
                <h3>Default Model</h3>
                <p>Select which model Kitana should use by default.</p>
                <div class="modal-row">
                    <select id="default-model-select"></select>
                    <button id="save-default-model" class="action-btn">Save</button>
                </div>
                <p id="default-model-feedback" class="feedback"></p>
            </section>
            <section>
                <h3>Maintenance</h3>
                <button id="clear-history" class="danger-btn">Clear All Chats</button>
                <p class="hint">This action removes every conversation from the database.</p>
            </section>
        </div>
    </div>
</div>

<template id="message-template">
    <article class="message">
        <div class="message__bubble"></div>
        <div class="message__meta">
            <time></time>
            <button class="copy-btn" title="Copy message">Copy</button>
        </div>
    </article>
</template>

<script src="assets/js/ui.js" defer></script>
<script src="assets/js/ollama.js" defer></script>
<script src="assets/js/main.js" defer></script>
</body>
</html>
