(() => {
    const typingIndicator = document.getElementById('typing-indicator');
    const chatWindow = document.getElementById('chat-window');
    const chatTitle = document.getElementById('chat-title');
    const chatUpdated = document.getElementById('chat-updated');
    const toggleThemeBtn = document.getElementById('toggle-theme');
    const messageTemplate = document.getElementById('message-template');

    const mediaQuery = window.matchMedia('(prefers-color-scheme: dark)');
    const STORAGE_THEME_KEY = 'kitana-theme';

    function formatTimestamp(isoString) {
        if (!isoString) {
            return '';
        }
        try {
            const date = new Date(isoString);
            return date.toLocaleString();
        } catch (err) {
            return isoString;
        }
    }

    function scrollToBottom() {
        if (!chatWindow) return;
        chatWindow.scrollTo({ top: chatWindow.scrollHeight, behavior: 'smooth' });
    }

    function showTyping() {
        typingIndicator?.classList.remove('hidden');
        scrollToBottom();
    }

    function hideTyping() {
        typingIndicator?.classList.add('hidden');
    }

    function createMessageElement({ role, content, created_at }) {
        const node = messageTemplate.content.cloneNode(true);
        const article = node.querySelector('.message');
        const bubble = node.querySelector('.message__bubble');
        const time = node.querySelector('time');
        const copyBtn = node.querySelector('.copy-btn');

        if (role === 'user') {
            article.classList.add('message--user');
        } else {
            article.classList.add('message--assistant');
        }

        bubble.textContent = content;
        time.textContent = formatTimestamp(created_at || new Date().toISOString());

        copyBtn.addEventListener('click', () => {
            navigator.clipboard.writeText(content).then(() => {
                copyBtn.textContent = 'Copied';
                setTimeout(() => {
                    copyBtn.textContent = 'Copy';
                }, 2000);
            }).catch(() => {
                copyBtn.textContent = 'Error';
                setTimeout(() => {
                    copyBtn.textContent = 'Copy';
                }, 2000);
            });
        });

        return article;
    }

    function appendMessage(message) {
        const element = createMessageElement(message);
        chatWindow?.appendChild(element);
        scrollToBottom();
        return element;
    }

    function clearMessages() {
        if (!chatWindow) return;
        chatWindow.innerHTML = '';
    }

    function updateChatHeader({ title, updated_at }) {
        if (title) {
            chatTitle.textContent = title;
        }
        if (updated_at) {
            chatUpdated.textContent = `Updated ${formatTimestamp(updated_at)}`;
        }
    }

    function setMessageStatus(text) {
        const node = document.getElementById('message-status');
        if (!node) return;
        node.textContent = text || '';
    }

    function applyTheme(mode) {
        document.body.dataset.theme = mode;
        if (mode === 'dark') {
            document.body.classList.add('theme-dark');
            document.body.classList.remove('theme-light');
        } else {
            document.body.classList.add('theme-light');
            document.body.classList.remove('theme-dark');
        }
    }

    function resolveTheme(preferred) {
        if (preferred === 'light' || preferred === 'dark') {
            return preferred;
        }
        return mediaQuery.matches ? 'dark' : 'light';
    }

    function loadTheme() {
        const stored = localStorage.getItem(STORAGE_THEME_KEY) || 'auto';
        const theme = resolveTheme(stored);
        applyTheme(theme);
        document.body.dataset.themePreference = stored;
    }

    function toggleTheme() {
        const current = document.body.dataset.themePreference || 'auto';
        let next;
        if (current === 'dark') {
            next = 'light';
        } else if (current === 'light') {
            next = 'auto';
        } else {
            next = 'dark';
        }
        localStorage.setItem(STORAGE_THEME_KEY, next);
        document.body.dataset.themePreference = next;
        applyTheme(resolveTheme(next));
    }

    function initTheme() {
        loadTheme();
        mediaQuery.addEventListener('change', loadTheme);
        toggleThemeBtn?.addEventListener('click', toggleTheme);
    }

    function playNotification() {
        const audio = new Audio('data:audio/wav;base64,UklGRiQAAABXQVZFZm10IBAAAAABAAEAQB8AAIA+AAACABAAZGF0YQAAAAA=');
        audio.play().catch(() => {});
    }

    window.KitanaUI = {
        showTyping,
        hideTyping,
        appendMessage,
        clearMessages,
        updateChatHeader,
        setMessageStatus,
        scrollToBottom,
        initTheme,
        playNotification,
    };

    document.addEventListener('DOMContentLoaded', () => {
        initTheme();
    });
})();
