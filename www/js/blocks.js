(() => {
    const saving = new Set();

    function read(name) {
        const pair = document.cookie.split('; ').find(item => item.startsWith(name + '='));
        const states = new Map();
        for (const part of (pair || '').slice(name.length + 1).split('.')) {
            const match = /^([hs]?)([1-9][0-9]{0,9})$/.exec(part);
            if (match) states.set(match[2], match[1]);
        }
        return states;
    }

    function serialize(states) {
        return Array.from(states, ([id, prefix]) => prefix + id).join('.');
    }

    function write(name, states) {
        const value = serialize(states);
        document.cookie = name + '=' + value + '; Path=/; Max-Age=31536000; SameSite=Lax'
            + (location.protocol === 'https:' ? '; Secure' : '');
    }

    async function save(name, id, action) {
        if (saving.has(id)) return;
        saving.add(id);
        try {
            const response = await fetch('/switch_blocks.php', {
                method: 'POST', keepalive: true,
                body: new URLSearchParams({bid: id, type: action === 'h' ? 'hide' : 'show', scope: name})
            });
            if (response.status !== 204) return;
            const states = read(name);
            if (states.get(id) === action) {
                if (action === 'h') states.set(id, '');
                else states.delete(id);
                write(name, states);
            }
        } catch {
            // При следующем открытии страницы повторим неподтверждённое изменение.
        } finally {
            saving.delete(id);
            const latest = read(name).get(id);
            if (latest && latest !== action) save(name, id, latest);
        }
    }

    window.block_switch = function (bid) {
        const id = String(bid);
        const body = document.getElementById('sb' + id);
        const icon = document.getElementById('picb' + id);
        if (!body || !icon) return;
        const name = icon.dataset.blockCookie;
        const hide = body.style.display !== 'none';
        const action = hide ? 'h' : 's';
        const states = read(name);
        states.set(id, action);
        write(name, states);
        body.style.display = hide ? 'none' : 'block';
        icon.src = hide ? '/pic/plus.gif' : '/pic/minus.gif';
        icon.alt = icon.title = hide ? 'Показать' : 'Скрыть';
        save(name, id, action);
    };

    document.addEventListener('DOMContentLoaded', () => {
        const icons = document.querySelectorAll('img[data-block-cookie]');
        if (!icons.length) return;
        const name = icons[0].dataset.blockCookie;
        const states = read(name);
        const original = serialize(states);
        for (const icon of icons) {
            const id = icon.id.slice(4);
            const body = document.getElementById('sb' + id);
            if (!body) continue;
            const pending = states.get(id);
            if (pending) save(name, id, pending);
            else if (body.style.display === 'none') states.set(id, '');
            else states.delete(id);
        }
        if (original !== serialize(states)) {
            write(name, states);
        }
        if (document.cookie.includes('hb=')) {
            document.cookie = 'hb=; Path=/; Max-Age=0; SameSite=Lax';
        }
    });
})();
