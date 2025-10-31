# Kitana - Offline Ollama Chatbot

Kitana is a fully self-contained web chatbot that runs completely offline once installed. It couples a PHP + SQLite backend with a lightweight HTML/CSS/JavaScript frontend and streams AI responses from an Ollama instance running on the same machine (`http://localhost:11434`).

> **Key Highlights**
> - No external CDN or SaaS dependencies required at runtime
> - Real-time streaming responses with typing indicator and autoscroll
> - Conversation management (create, list, load, delete, clear all)
> - Admin panel to monitor Ollama, pick a default model, and purge history
> - Dark/light theme toggle, message timestamps, per-message copy, Markdown export

---

## Prerequisites

- **PHP** 8.1 or newer with SQLite3 and cURL extensions enabled
- **SQLite** (bundled with PHP, no separate service needed)
- **Ollama** installed locally with at least one model pulled
- A web server capable of running PHP (Apache, Nginx with PHP-FPM, PHP built-in server, XAMPP, etc.)

### Ollama Quickstart

```bash
# Install Ollama from https://ollama.com/download
ollama pull llama3.2
ollama serve
```

Ensure Ollama is reachable at `http://localhost:11434` before using Kitana.

---

## Installation

1. Copy the entire `textkitana-chatbot/` directory into your web root (for example `/var/www/html/` or `htdocs/`).
2. Make sure the `db/` directory is writable by the web server user (`www-data`, `apache`, `nginx`, etc.).
3. Visit `http://your-host/textkitana-chatbot/install.php` in your browser.
   - Click **Create / Update Database** to generate `db/kitana.db` and required tables.
4. Confirm Ollama is running locally with your desired models available.
5. Access the chatbot at `http://your-host/textkitana-chatbot/index.php`.

The application will continue to function offline as long as Ollama remains available locally.

---

## Project Structure

```
textkitana-chatbot/
??? index.php                 # Main chat interface
??? install.php               # One-time installer for database
??? config.php                # Core configuration values
??? .htaccess                 # Security hardening
??? README.md                 # This document
??? api/
?   ??? chat.php              # Streaming chat handler
?   ??? create-chat.php       # Create new conversation
?   ??? delete-chat.php       # Delete conversation(s)
?   ??? list-chats.php        # List all chats
?   ??? load-chat.php         # Fetch messages for a chat
?   ??? models.php            # List / set Ollama models
?   ??? status.php            # Health information
??? assets/
?   ??? css/style.css         # Responsive styling
?   ??? js/main.js            # Frontend orchestration
?   ??? js/ollama.js          # API + streaming helpers
?   ??? js/ui.js              # UI utilities (theme, typing, etc.)
?   ??? icons/                # Placeholder for future icons
??? db/kitana.db              # SQLite database (auto-created)
??? includes/
?   ??? db.php                # PDO connection + settings helpers
?   ??? functions.php         # CSRF, rate-limit, sanitisation
?   ??? ollama.php            # Ollama HTTP helpers
```

---

## Usage Notes

- **Model Selection**: The sidebar dropdown lists every local Ollama model. Use the settings dialog to persist a default model for all sessions; per-chat overrides are honoured immediately.
- **Streaming**: Responses stream in real time. A typing indicator appears while awaiting Ollama.
- **Conversation Tools**: Delete individual chats via the trash icon, clear all history from Settings, or export a chat to Markdown.
- **Security**: All write operations enforce CSRF protection and lightweight per-session rate limiting. Inputs are sanitised before display, and sensitive directories are blocked via `.htaccess`.

---

## PHP Built-in Server (Optional Testing)

```bash
cd /path/to/textkitana-chatbot
php -S localhost:8080
```

Visit `http://localhost:8080/index.php` while Ollama runs locally.

---

## Troubleshooting

- **Ollama Offline**: The settings panel reports the current status. Ensure `ollama serve` is active and reachable on the host running PHP.
- **No Models Listed**: Run `ollama list` to verify local models. Pull additional models as needed (`ollama pull <model>`).
- **Database Errors**: Confirm the web server user can write to `db/`. Re-run `install.php` if schema changes are required.
- **Streaming Issues**: Modern browsers are required for `fetch` streaming (Chromium, Firefox, Safari 17+). Older browsers may not support real-time updates.

---

## License

This project is provided as-is for offline experimentation with Ollama-powered chatbots. Adapt freely to suit your deployment environment.
