(() => {
    const API = window.KitanaAPI;
    const UI = window.KitanaUI;

    const chatListEl = document.getElementById('chat-list');
    const newChatBtn = document.getElementById('new-chat');
    const messageForm = document.getElementById('message-form');
    const messageInput = document.getElementById('message-input');
    const modelSelect = document.getElementById('model-select');
    const refreshModelsBtn = document.getElementById('refresh-models');
    const settingsModal = document.getElementById('settings-modal');
    const openSettingsBtn = document.getElementById('open-settings');
    const closeSettingsBtn = document.getElementById('close-settings');
    const defaultModelSelect = document.getElementById('default-model-select');
    const saveDefaultModelBtn = document.getElementById('save-default-model');
    const defaultModelFeedback = document.getElementById('default-model-feedback');
    const ollamaStatusEl = document.getElementById('ollama-status');
    const clearHistoryBtn = document.getElementById('clear-history');
    const clearChatBtn = document.getElementById('clear-chat');
    const exportChatBtn = document.getElementById('export-chat');

    const state = {
        chats: [],
        currentChatId: null,
        currentChatMeta: null,
        isStreaming: false,
        abortController: null,
        currentModel: document.querySelector('meta[name="kitana-default-model"]').content,
    };

    function setStreaming(isStreaming) {
        state.isStreaming = isStreaming;
        const sendBtn = document.getElementById('send-message');
        if (sendBtn) {
            sendBtn.disabled = isStreaming;
            sendBtn.textContent = isStreaming ? 'Streaming...' : 'Send';
        }
        messageInput.disabled = isStreaming;
    }

    function selectChatElement(chatId) {
        chatListEl.querySelectorAll('.conversation').forEach((el) => {
            if (Number(el.dataset.id) === Number(chatId)) {
                el.classList.add('active');
            } else {
                el.classList.remove('active');
            }
        });
    }

    function renderChatList() {
        chatListEl.innerHTML = '';
        if (state.chats.length === 0) {
            const empty = document.createElement('p');
            empty.className = 'empty-state';
            empty.textContent = 'No conversations yet.';
            chatListEl.appendChild(empty);
            return;
        }

        state.chats.forEach((chat) => {
            const button = document.createElement('button');
            button.className = 'conversation';
            button.dataset.id = chat.id;
            button.innerHTML = `
                <span class="conversation__title">${chat.title}</span>
                <span class="conversation__preview">${chat.last_message || 'No messages yet'}</span>
            `;
            button.addEventListener('click', () => {
                if (state.isStreaming) {
                    alert('Wait for the current response to finish.');
                    return;
                }
                loadConversation(chat.id);
            });
            chatListEl.appendChild(button);
        });
        if (state.currentChatId) {
            selectChatElement(state.currentChatId);
        }
    }

    async function refreshChats() {
        try {
            const { chats } = await API.listChats();
            state.chats = chats;
            renderChatList();
        } catch (err) {
            console.error(err);
            UI.setMessageStatus(err.message);
        }
    }

    async function loadConversation(chatId) {
        try {
            const { chat, messages } = await API.loadChat(chatId);
            state.currentChatId = chat.id;
            state.currentChatMeta = chat;
            selectChatElement(chat.id);
            UI.clearMessages();
            UI.updateChatHeader(chat);
            messages.forEach((message) => UI.appendMessage(message));
        } catch (err) {
            UI.setMessageStatus(err.message);
        }
    }

    async function ensureChatSelected() {
        if (state.currentChatId) return state.currentChatId;
        try {
            const { chat } = await API.createChat();
            state.chats.unshift(chat);
            state.currentChatId = chat.id;
            state.currentChatMeta = chat;
            renderChatList();
            selectChatElement(chat.id);
            UI.updateChatHeader(chat);
            return chat.id;
        } catch (err) {
            UI.setMessageStatus(err.message);
            throw err;
        }
    }

    async function handleMessageSubmit(event) {
        event.preventDefault();
        if (state.isStreaming) {
            return;
        }
        const content = messageInput.value.trim();
        if (!content) {
            return;
        }

        try {
            const chatId = await ensureChatSelected();
            const timestamp = new Date().toISOString();

            UI.appendMessage({ role: 'user', content, created_at: timestamp });
            messageInput.value = '';
            UI.showTyping();
            UI.setMessageStatus('Waiting for Kitana...');

            const assistantNode = UI.appendMessage({ role: 'assistant', content: '', created_at: timestamp });
            const bubble = assistantNode.querySelector('.message__bubble');

            const controller = new AbortController();
            state.abortController = controller;
            setStreaming(true);

            try {
                await API.streamChat({
                    chatId,
                    message: content,
                    model: state.currentModel,
                    signal: controller.signal,
                    onToken: (delta, total) => {
                        bubble.textContent = total;
                        UI.scrollToBottom();
                    },
                    onDone: (full) => {
                        UI.hideTyping();
                        UI.setMessageStatus('');
                        bubble.textContent = full;
                        UI.playNotification();
                        refreshChats();
                    },
                    onError: (error) => {
                        bubble.textContent = error;
                        assistantNode.classList.add('message--error');
                        UI.hideTyping();
                    },
                });
            } catch (err) {
                console.error(err);
                bubble.textContent = err.message;
                assistantNode.classList.add('message--error');
                UI.hideTyping();
                UI.setMessageStatus(err.message);
            } finally {
                setStreaming(false);
                state.abortController = null;
            }
        } catch (err) {
            UI.setMessageStatus(err.message);
        }
    }

    async function handleNewChat() {
        try {
            const { chat } = await API.createChat();
            state.chats.unshift(chat);
            renderChatList();
            await loadConversation(chat.id);
        } catch (err) {
            UI.setMessageStatus(err.message);
        }
    }

    async function handleDeleteCurrentChat() {
        if (!state.currentChatId) return;
        if (!confirm('Delete this conversation permanently?')) {
            return;
        }
        try {
            await API.deleteChat(state.currentChatId);
            state.currentChatId = null;
            state.currentChatMeta = null;
            UI.clearMessages();
            UI.updateChatHeader({ title: 'Select or create a chat', updated_at: '' });
            await refreshChats();
        } catch (err) {
            UI.setMessageStatus(err.message);
        }
    }

    function openSettings() {
        settingsModal.classList.remove('hidden');
        loadStatus();
    }

    function closeSettings() {
        settingsModal.classList.add('hidden');
    }

    async function loadStatus() {
        try {
            const data = await API.status();
            ollamaStatusEl.textContent = data.ollama_online ? 'Ollama is online' : 'Ollama is offline';
            if (!data.ollama_online) {
                ollamaStatusEl.classList.add('offline');
            } else {
                ollamaStatusEl.classList.remove('offline');
            }
            state.currentModel = state.currentModel || data.default_model;
        } catch (err) {
            ollamaStatusEl.textContent = err.message;
            ollamaStatusEl.classList.add('offline');
        }
    }

    async function refreshModels() {
        try {
            const data = await API.listModels();
            populateModelSelects(data.models, data.default_model);
        } catch (err) {
            UI.setMessageStatus(`Model list error: ${err.message}`);
        }
    }

    function populateModelSelects(models, defaultModel) {
        modelSelect.innerHTML = '';
        defaultModelSelect.innerHTML = '';

        if (!Array.isArray(models) || models.length === 0) {
            const option = document.createElement('option');
            option.value = defaultModel;
            option.textContent = defaultModel || 'No models found';
            modelSelect.appendChild(option);
            defaultModelSelect.appendChild(option.cloneNode(true));
            state.currentModel = defaultModel;
            return;
        }

        models.forEach((model) => {
            const name = model.name || model;
            const option = document.createElement('option');
            option.value = name;
            option.textContent = name;
            modelSelect.appendChild(option);

            const option2 = option.cloneNode(true);
            defaultModelSelect.appendChild(option2);
        });

        const resolved = defaultModel || models[0].name || models[0];
        modelSelect.value = resolved;
        defaultModelSelect.value = resolved;
        state.currentModel = resolved;
    }

    async function handleSaveDefaultModel() {
        const model = defaultModelSelect.value;
        try {
            const { default_model } = await API.saveDefaultModel(model);
            state.currentModel = default_model;
            defaultModelFeedback.textContent = 'Saved!';
            modelSelect.value = default_model;
        } catch (err) {
            defaultModelFeedback.textContent = err.message;
        }
        setTimeout(() => {
            defaultModelFeedback.textContent = '';
        }, 2500);
    }

    async function handleClearHistory() {
        if (!confirm('This will remove all chats permanently. Continue?')) {
            return;
        }
        try {
            await API.clearChats();
            state.currentChatId = null;
            state.currentChatMeta = null;
            UI.clearMessages();
            await refreshChats();
        } catch (err) {
            UI.setMessageStatus(err.message);
        }
    }

    async function handleExportChat() {
        if (!state.currentChatId) return;
        try {
            const { chat, messages } = await API.loadChat(state.currentChatId);
            const lines = [`# ${chat.title}`, '', `> Exported: ${new Date().toLocaleString()}`, ''];
            messages.forEach((msg) => {
                lines.push(`**${msg.role === 'user' ? 'You' : 'Kitana'} (${new Date(msg.created_at).toLocaleString()})**`);
                lines.push('');
                lines.push(msg.content);
                lines.push('');
            });
            const blob = new Blob([lines.join('\n')], { type: 'text/markdown' });
            const url = URL.createObjectURL(blob);
            const link = document.createElement('a');
            link.href = url;
            link.download = `${chat.title.replace(/[^a-z0-9]/gi, '_').toLowerCase()}_${chat.id}.md`;
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            URL.revokeObjectURL(url);
        } catch (err) {
            UI.setMessageStatus(err.message);
        }
    }

    function attachEvents() {
        messageForm.addEventListener('submit', handleMessageSubmit);
        newChatBtn.addEventListener('click', handleNewChat);
        modelSelect.addEventListener('change', () => {
            state.currentModel = modelSelect.value;
        });
        refreshModelsBtn.addEventListener('click', refreshModels);
        openSettingsBtn.addEventListener('click', openSettings);
        closeSettingsBtn.addEventListener('click', closeSettings);
        settingsModal.addEventListener('click', (event) => {
            if (event.target === settingsModal) {
                closeSettings();
            }
        });
        saveDefaultModelBtn.addEventListener('click', handleSaveDefaultModel);
        clearHistoryBtn.addEventListener('click', handleClearHistory);
        clearChatBtn.addEventListener('click', handleDeleteCurrentChat);
        exportChatBtn.addEventListener('click', handleExportChat);
    }

    async function bootstrap() {
        attachEvents();
        await refreshChats();
        await refreshModels();
    }

    document.addEventListener('DOMContentLoaded', bootstrap);
})();
