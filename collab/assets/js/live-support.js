(() => {
    const watch = document.querySelector('[data-support-watch]');
    if (watch) {
        const statusUrl = watch.dataset.statusUrl;
        const initialStatus = watch.dataset.initialStatus;
        let checking = false;

        const checkStatus = async () => {
            if (checking) return;
            checking = true;
            try {
                const response = await fetch(statusUrl, { headers: { Accept: 'application/json' }, cache: 'no-store' });
                if (!response.ok) throw new Error('Unable to check support status.');
                const result = await response.json();
                if (result.ok && result.status !== initialStatus) window.location.reload();
            } catch (error) {
                console.error(error);
            } finally {
                checking = false;
            }
        };

        window.setInterval(checkStatus, 2500);
    }

    document.querySelectorAll('[data-live-support]').forEach((chat) => {
        const apiBase = chat.dataset.apiBase;
        const thread = chat.querySelector('[data-support-thread]');
        const form = chat.querySelector('[data-support-chat-form]');
        const status = chat.querySelector('[data-support-chat-status]');
        const input = form.querySelector('textarea[name="body"]');
        let lastId = Number(chat.dataset.lastId || 0);
        let loading = false;

        const appendMessage = (message) => {
            if (thread.querySelector(`[data-message-id="${Number(message.id)}"]`)) return;
            const empty = thread.querySelector('[data-support-empty]');
            if (empty) empty.remove();

            const article = document.createElement('article');
            article.className = `live-support-message${(chat.dataset.side === 'visitor' && message.sender_type === 'visitor') || (chat.dataset.side === 'admin' && message.sender_type === 'admin') ? ' is-mine' : ''}`;
            article.dataset.messageId = String(message.id);

            const sender = document.createElement('strong');
            sender.textContent = message.sender_name;
            const body = document.createElement('p');
            body.textContent = message.body;
            const time = document.createElement('time');
            time.textContent = new Date(message.created_at.replace(' ', 'T')).toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' });

            article.append(sender, body, time);
            thread.append(article);
            thread.scrollTop = thread.scrollHeight;
            lastId = Math.max(lastId, Number(message.id));
            chat.dataset.lastId = String(lastId);
        };

        const poll = async () => {
            if (loading) return;
            loading = true;
            try {
                const response = await fetch(`${apiBase}/messages?after=${lastId}`, { headers: { Accept: 'application/json' }, cache: 'no-store' });
                const result = await response.json();
                if (!response.ok || !result.ok) throw new Error(result.error || 'Unable to load new messages.');
                result.messages.forEach(appendMessage);
                status.textContent = 'You’re connected to the support conversation.';
            } catch (error) {
                status.textContent = error.message;
            } finally {
                loading = false;
            }
        };

        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            const formData = new FormData(form);
            const body = new URLSearchParams();
            formData.forEach((value, key) => body.append(key, value));
            input.disabled = true;

            try {
                const response = await fetch(`${apiBase}/messages`, {
                    method: 'POST',
                    headers: { Accept: 'application/json', 'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8' },
                    body,
                });
                const result = await response.json();
                if (!response.ok || !result.ok) throw new Error(result.error || 'Unable to send your message.');
                input.value = '';
                status.textContent = 'Message sent.';
                await poll();
            } catch (error) {
                status.textContent = error.message;
            } finally {
                input.disabled = false;
                input.focus();
            }
        });

        window.setInterval(poll, 1800);
        poll();
    });
})();
