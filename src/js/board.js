(() => {
    const msgBox = document.getElementById('messages-box');
    const form = document.getElementById('chat-input-line');
    const nickInput = document.getElementById('username');
    const msgInput = document.getElementById('chat-message');
    const submitBtn = form ? form.querySelector('button[type="submit"]') : null;
    const errBadge = document.getElementById('js-error');
    const lockBadge = document.getElementById('js-lock-badge');
    const userLabel = document.getElementById('js-current-user');

    if (!msgBox) return;

    const board = msgBox.dataset.board || 'b';
    const showHistory = msgBox.dataset.history === '1';
    const isAdmin = msgBox.dataset.isAdmin === '1';
    let lastId = parseInt(msgBox.dataset.lastId || '0', 10);
    let lastClearId = parseInt(msgBox.dataset.clearId || '0', 10);
    let isPolling = false;
    let pollTimer = null;

    msgBox.scrollTop = msgBox.scrollHeight;

    function isNearBottom() {
        return (msgBox.scrollHeight - msgBox.scrollTop - msgBox.clientHeight) < 40;
    }

    function setError(text) {
        if (!errBadge) return;
        if (text) {
            errBadge.textContent = '[ERR: ' + text + ']';
            errBadge.hidden = false;
        } else {
            errBadge.textContent = '';
            errBadge.hidden = true;
        }
    }

    function setChatLocked(locked) {
        if (lockBadge) lockBadge.hidden = !locked;
        if (isAdmin) return;
        if (nickInput) nickInput.disabled = locked;
        if (msgInput) {
            msgInput.disabled = locked;
            msgInput.required = !locked;
            msgInput.placeholder = locked ? 'buffer read-only' : 'enter message...';
        }
        if (submitBtn) submitBtn.disabled = locked;
    }

    function appendMessage(msg) {
        const emptyLine = msgBox.querySelector('.system-line');
        if (emptyLine) emptyLine.remove();

        const role = ['anon', 'user', 'admin'].includes(msg.usertype) ? msg.usertype : 'anon';

        const row = document.createElement('div');
        row.className = 'msg-row';

        const timeSpan = document.createElement('span');
        timeSpan.className = 'col-time';
        timeSpan.textContent = msg.hour;

        const userSpan = document.createElement('span');
        userSpan.className = 'col-user role-' + role;
        userSpan.textContent = '<' + msg.user + '>';

        const textSpan = document.createElement('span');
        textSpan.className = 'col-text';
        textSpan.textContent = msg.message;

        row.append(timeSpan, userSpan, textSpan);
        msgBox.appendChild(row);
    }

    async function poll(forceScroll = false) {
        if (isPolling) return;
        isPolling = true;

        try {
            const url = `index.php?page=api&action=poll&b=${encodeURIComponent(board)}&after=${lastId}&history=${showHistory ? 1 : 0}`;
            const res = await fetch(url, { credentials: 'same-origin' });

            if (res.status === 401 || res.status === 403 || res.status === 503) {
                clearInterval(pollTimer);
                window.location.reload();
                return;
            }
            if (!res.ok) return;

            const data = await res.json();
            setChatLocked(Boolean(data.chat_locked));

            // if an admin triggered [SOFT_CLEAR], clear the visible buffer live
            if (!showHistory && typeof data.global_clear_id === 'number' && data.global_clear_id > lastClearId) {
                lastClearId = data.global_clear_id;
                lastId = Math.max(lastId, lastClearId);
                msgBox.innerHTML = '<div class="system-line">* Buffer cleared by operator.</div>';
            }

            if (Array.isArray(data.messages) && data.messages.length > 0) {
                const stickToBottom = forceScroll || isNearBottom();
                for (const msg of data.messages) {
                    const id = parseInt(msg.id, 10);
                    if (id > lastId) {
                        appendMessage(msg);
                        lastId = id;
                    }
                }
                if (stickToBottom) {
                    msgBox.scrollTop = msgBox.scrollHeight;
                }
            }
        } catch (_) {
            // network glitch; next tick will retry
        } finally {
            isPolling = false;
        }
    }

    if (form && msgInput) {
        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            if (!msgInput.value.trim()) return;

            setError('');
            if (submitBtn) submitBtn.disabled = true;

            try {
                const res = await fetch(`index.php?page=api&action=send&b=${encodeURIComponent(board)}`, {
                    method: 'POST',
                    body: new FormData(form),
                    credentials: 'same-origin',
                });

                if (res.status === 401 || res.status === 503) {
                    window.location.reload();
                    return;
                }

                const data = await res.json();
                if (!res.ok) {
                    setError(data.error || 'Failed to send.');
                } else {
                    msgInput.value = '';
                    if (userLabel && data.user) {
                        userLabel.textContent = data.user;
                    }
                    await poll(true);
                }
            } catch (_) {
                setError('Network error.');
            } finally {
                if (submitBtn && !msgInput.disabled) submitBtn.disabled = false;
                msgInput.focus();
            }
        });
    }

    pollTimer = setInterval(() => {
        if (!document.hidden) poll();
    }, 2500);

    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) poll();
    });
})();
