(() => {
    const {radio, token} = JSON.parse(document.querySelector('#radio-data').textContent);
    const form = document.querySelector('#radio-form');
    const fields = form.elements;
    const list = document.querySelector('#radio-list');
    const status = form.querySelector('output');
    const files = document.querySelector('#radio-files');
    const controls = form.querySelector('fieldset');
    fields.station.value = radio.name;
    fields.volume.value = radio.volume;
    fields.stream.value = radio.stream;
    fields.mode.value = radio.mode;
    fields.fallback.checked = radio.fallback;
    fields.mode.onchange = () => fields.stream.required = fields.mode.value === 'live';
    fields.mode.onchange();

    function render() {
        list.replaceChildren();
        radio.tracks.forEach((track, i) => {
            const row = document.createElement('div');
            row.className = 'track';
            const title = document.createElement('input');
            title.value = track.title;
            title.required = true;
            title.maxLength = 150;
            title.setAttribute('aria-label', 'Название трека ' + (i + 1));
            title.oninput = () => track.title = title.value;
            row.append(i + 1 + '.', title);
            function button(label, action, disabled = false) {
                const b = document.createElement('button');
                b.type = 'button';
                b.textContent = label;
                b.disabled = disabled;
                b.onclick = () => { action(); render(); };
                row.append(b);
            }
            button('Выше', () => radio.tracks.splice(i - 1, 0, ...radio.tracks.splice(i, 1)), i === 0);
            button('Ниже', () => radio.tracks.splice(i + 1, 0, ...radio.tracks.splice(i, 1)), i === radio.tracks.length - 1);
            button('Удалить', () => {
                if (confirm('При сохранении файл будет удалён. Продолжить?')) radio.tracks.splice(i, 1);
            });
            const preview = new Audio();
            preview.controls = true;
            preview.preload = 'none';
            preview.src = '/radio/tracks/' + track.file;
            row.append(preview);
            list.append(row);
        });
        if (!radio.tracks.length) list.textContent = 'Плейлист пуст';
    }
    render();

    async function send(query, body) {
        const response = await fetch('/radio/manage.php' + query, {
            method: 'POST', headers: {'X-Radio-Token': token}, body
        });
        const result = await response.json();
        if (!response.ok) throw new Error(result.error);
        return result;
    }
    async function run(action) {
        controls.disabled = true;
        try { await action(); }
        catch (error) { status.textContent = error.message; }
        finally { controls.disabled = false; }
    }
    form.onsubmit = event => {
        event.preventDefault();
        run(async () => {
            const data = {...radio, name: fields.station.value, mode: fields.mode.value,
                volume: fields.volume.value, stream: fields.stream.value, fallback: fields.fallback.checked};
            Object.assign(radio, await send('', JSON.stringify(data)));
            render();
            status.textContent = radio.mode === 'playlist' && !radio.tracks.length
                ? 'Настройки сохранены. Плейлист пуст: загрузите трек или выберите прямой эфир.'
                : 'Настройки сохранены.';
            document.dispatchEvent(new Event('club-radio-updated'));
        });
    };
    async function upload(file) {
        if (!file.size) throw new Error('Пустой файл. ' + file.name);
        if (file.size > 64 * 1024 * 1024) throw new Error('Файл больше 64 МБ. ' + file.name);
        const url = URL.createObjectURL(file);
        const player = new Audio();
        try {
            await new Promise((resolve, reject) => {
                player.onloadedmetadata = resolve;
                player.onerror = () => reject(new Error('Не удалось прочитать аудио. ' + file.name));
                player.src = url;
            });
            const size = 1024 * 1024;
            for (let offset = 0; offset < file.size; offset += size) {
                status.textContent = file.name + ' · ' + Math.floor(offset / file.size * 100) + '%';
                const last = offset + size >= file.size;
                const params = new URLSearchParams({offset, last: Number(last), duration: player.duration,
                    revision: radio.revision, title: file.name.replace(/\.[^.]+$/, '')});
                const result = await send('?' + params, file.slice(offset, offset + size));
                if (last) {
                    radio.revision = result.revision;
                    radio.tracks.push(result.tracks.at(-1));
                    render();
                }
            }
        } finally { URL.revokeObjectURL(url); }
    }
    files.onchange = () => run(async () => {
        const selected = Array.from(files.files);
        files.value = '';
        for (const file of selected) await upload(file);
        status.textContent = 'Добавлено треков — ' + selected.length;
        document.dispatchEvent(new Event('club-radio-updated'));
    });
})();
