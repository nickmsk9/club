(() => {
    const byId = id => document.getElementById(id);
    const bar = byId('cometchat_base');
    const account = Number(bar.dataset.account);
    const panel = byId('tc-panel');
    if (!account || !panel) return;
    const page = byId('tc-page');
    const list = byId('tc-list');
    const form = byId('tc-form');
    const input = form.querySelector('input');
    const error = byId('tc-error');
    const badge = byId('tc-count');
    const tabs = bar.querySelectorAll('[data-view]');
    const labels = {room: 'Общий чат', contacts: 'Диалоги', news: 'Объявления', private: 'Личные сообщения'};
    const drafts = new Map();
    const clock = new Intl.DateTimeFormat('ru', {hour: '2-digit', minute: '2-digit'});
    let view = 'status', peer = 0, version = 0, read = 0, timer, previous;
    if (page) {
        page.append(panel);
        byId('tc-close').hidden = true;
    }

    function element(tag, text, style) {
        const node = document.createElement(tag);
        node.textContent = text;
        if (style) node.className = style;
        return node;
    }

    function person(id, name, style) {
        const button = element('button', name, style);
        button.type = 'button';
        button.onclick = () => open('private', Number(id));
        return button;
    }

    function render(data) {
        badge.hidden = !data.unread;
        badge.textContent = String(data.unread);
        if (view === 'status') return;
        if (data.name) byId('tc-title').textContent = data.name;
        const rows = data.contacts || data.messages || [];
        const signature = JSON.stringify(rows);
        if (signature === previous) return;
        const bottom = !previous || list.scrollHeight - list.clientHeight - list.scrollTop < 50;
        previous = signature;
        const nodes = [];
        for (const row of rows) {
            if (view === 'contacts') {
                const button = person(row.id, row.username, 'tc-person');
                if (+row.online) button.prepend(element('span', '', 'tc-dot'));
                if (+row.friend) button.append(' ★');
                if (row.unread) button.append(element('b', row.unread));
                nodes.push(button);
                continue;
            }
            const own = +row.userid === account;
            const line = element('div', '', own ? 'tc-line tc-own' : 'tc-line');
            const date = new Date(Number(row.sent) * 1000);
            const time = element('time', clock.format(date));
            time.title = date.toLocaleString('ru');
            line.append(time);
            if (view === 'room' && !own) {
                line.append(person(row.userid, row.username), document.createElement('br'));
            }
            line.append(row.message);
            nodes.push(line);
            if (view === 'private' && !own) read = Math.max(read, Number(row.id));
        }
        if (!rows.length) nodes.push(element('div', view === 'contacts'
            ? 'Здесь появятся друзья, пользователи онлайн и ваши собеседники.'
            : view === 'news' ? 'Пока нет объявлений.' : 'Пока нет сообщений.'));
        list.replaceChildren(...nodes);
        if (bottom && (view === 'room' || view === 'private')) list.scrollTop = list.scrollHeight;
    }

    async function update(text) {
        clearTimeout(timer);
        const current = ++version;
        const body = new URLSearchParams({account, view, peer});
        if (text) body.set('text', text);
        if (read) body.set('read', read);
        try {
            const response = await fetch('/chat.php', {
                method: 'POST', headers: {'X-Requested-With': 'TorrentChat'}, body,
                signal: AbortSignal.timeout(12000)
            });
            if (current !== version) return;
            const data = await response.json();
            if (current !== version) return;
            if (data.error || !response.ok) {
                if (response.status === 401 || response.status === 403) list.replaceChildren();
                error.textContent = data.error || 'Чат временно недоступен.';
                error.hidden = false;
                return;
            }
            if (text && input.value.trim() === text) input.value = '';
            if (read && body.has('read')) read = 0;
            error.hidden = true;
            render(data);
        } catch {
            if (current === version) {
                error.textContent = 'Нет связи с чатом. Повторяем подключение…';
                error.hidden = false;
            }
        } finally {
            if (current === version) {
                input.readOnly = false;
                if (!document.hidden) timer = setTimeout(() => update(), view === 'status' ? 20000 : 4000);
            }
        }
    }

    function open(next, id = 0) {
        drafts.set(view + peer, input.value);
        view = next;
        peer = id;
        read = 0;
        previous = null;
        list.textContent = 'Загрузка…';
        panel.hidden = view === 'status';
        error.hidden = true;
        byId('tc-title').textContent = labels[view] || '';
        byId('tc-back').hidden = view !== 'private';
        form.hidden = view !== 'private' && view !== 'room';
        input.readOnly = false;
        input.value = drafts.get(view + peer) || '';
        input.placeholder = view === 'private' ? 'Личное сообщение…' : 'Сообщение для всех…';
        for (const tab of tabs) {
            tab.setAttribute('aria-expanded', String(tab.dataset.view === (view === 'private' ? 'contacts' : view)));
        }
        update();
    }

    for (const tab of tabs) {
        tab.onclick = () => open(!page && tab.dataset.view === view ? 'status' : tab.dataset.view);
    }
    byId('tc-back').onclick = () => open('contacts');
    byId('tc-close').onclick = () => open('status');
    form.onsubmit = event => {
        event.preventDefault();
        const text = input.value.trim();
        if (!text || input.readOnly) return;
        input.readOnly = true;
        update(text);
    };
    document.addEventListener('visibilitychange', () => {
        if (document.hidden) clearTimeout(timer);
        else if (!input.readOnly) update();
    });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && !page && !panel.hidden) open('status');
    });
    // Кнопка «Приват» в старом блоке shoutbox.
    window.jqcc ??= {};
    window.jqcc.cometchat ??= {};
    window.jqcc.cometchat.chatWith = id => {
        if (+id > 0 && +id !== account) open('private', +id);
    };
    open(page ? 'room' : 'status');
})();
