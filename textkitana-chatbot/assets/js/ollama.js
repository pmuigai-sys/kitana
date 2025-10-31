(() => {
    const csrfToken = document.querySelector('meta[name="kitana-csrf"]').content;

    async function handleJson(response) {
        const data = await response.json().catch(() => ({}));
        if (!response.ok || data.success === false) {
            const message = data.error || `Request failed with status ${response.status}`;
            throw new Error(message);
        }
        return data;
    }

    async function listChats() {
        const response = await fetch('api/list-chats.php', { credentials: 'same-origin' });
        return handleJson(response);
    }

    async function loadChat(chatId) {
        const response = await fetch(`api/load-chat.php?chat_id=${encodeURIComponent(chatId)}`, { credentials: 'same-origin' });
        return handleJson(response);
    }

    async function createChat() {
        const body = new URLSearchParams({ csrf_token: csrfToken });
        const response = await fetch('api/create-chat.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body,
            credentials: 'same-origin',
        });
        return handleJson(response);
    }

    async function deleteChat(chatId) {
        const body = new URLSearchParams({ chat_id: chatId, csrf_token: csrfToken });
        const response = await fetch('api/delete-chat.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body,
            credentials: 'same-origin',
        });
        return handleJson(response);
    }

    async function clearChats() {
        return deleteChat('all');
    }

    async function listModels() {
        const response = await fetch('api/models.php', { credentials: 'same-origin' });
        return handleJson(response);
    }

    async function saveDefaultModel(model) {
        const body = new URLSearchParams({ model, csrf_token: csrfToken });
        const response = await fetch('api/models.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body,
            credentials: 'same-origin',
        });
        return handleJson(response);
    }

    async function status() {
        const response = await fetch('api/status.php', { credentials: 'same-origin' });
        return handleJson(response);
    }

    async function streamChat({ chatId, message, model, onToken, onDone, onError, signal }) {
        const body = new URLSearchParams({
            chat_id: chatId,
            message,
            model,
            csrf_token: csrfToken,
        });

        const response = await fetch('api/chat.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body,
            credentials: 'same-origin',
            signal,
        });

        if (!response.ok) {
            const text = await response.text();
            throw new Error(text || `Chat request failed with HTTP ${response.status}`);
        }

        const reader = response.body?.getReader();
        if (!reader) {
            throw new Error('Streaming is not supported by this browser.');
        }

        const decoder = new TextDecoder();
        let assistantText = '';
        let buffer = '';
        let doneReceived = false;

        async function processLine(line) {
            if (!line.trim()) return;
            let data;
            try {
                data = JSON.parse(line);
            } catch (err) {
                console.warn('Unable to parse chunk', line);
                return;
            }

            if (data.error) {
                if (onError) onError(data.error);
                throw new Error(data.error);
            }

            if (data.message && data.message.content) {
                assistantText += data.message.content;
                if (onToken) onToken(data.message.content, assistantText);
            }

            if (data.done) {
                doneReceived = true;
                if (onDone) onDone(assistantText);
            }
        }

        while (true) {
            const { value, done } = await reader.read();
            if (done) break;
            buffer += decoder.decode(value, { stream: true });
            const lines = buffer.split('\n');
            buffer = lines.pop() ?? '';
            for (const line of lines) {
                await processLine(line);
            }
        }

        buffer += decoder.decode();
        if (buffer) {
            await processLine(buffer);
        }

        if (!doneReceived && onDone) {
            onDone(assistantText);
        }

        return assistantText;
    }

    window.KitanaAPI = {
        listChats,
        loadChat,
        createChat,
        deleteChat,
        clearChats,
        listModels,
        saveDefaultModel,
        status,
        streamChat,
    };
})();
