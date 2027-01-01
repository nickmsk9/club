const byId = id => document.getElementById(id);
const audio = byId('audio');
const play = byId('play');
const volume = byId('volume');
const statusLine = byId('status');
const retry = byId('retry');
let station, clockOffset = 0, waiting, reconnect;
let requested = false, fallback = false, attempts = 0, failedTracks = 0, fetching = false;
let generation = 0;

function showStatus(text) {
    statusLine.textContent = text;
    document.body.classList.toggle('playing', requested && !audio.paused && audio.readyState >= 3);
    play.textContent = requested ? 'Ⅱ' : '▶';
    play.setAttribute('aria-label', requested ? 'Остановить' : 'Слушать');
}

function setVolume(value) {
    volume.value = value;
    audio.volume = volume.value / 100;
    audio.muted = +volume.value === 0;
    byId('level').value = volume.value + '%';
    byId('mute').textContent = audio.muted ? '🔇' : '🔊';
    byId('mute').setAttribute('aria-label', audio.muted ? 'Включить звук' : 'Выключить звук');
}
volume.oninput = () => {
    setVolume(volume.value);
    try { localStorage.setItem('anime-radio-volume', volume.value); } catch {}
};
let previousVolume = 60;
byId('mute').onclick = () => {
    if (+volume.value) previousVolume = +volume.value;
    setVolume(audio.muted ? previousVolume : 0);
};

function stop() {
    generation++;
    clearTimeout(waiting);
    clearTimeout(reconnect);
    audio.onerror = audio.onended = audio.onloadedmetadata = audio.onplaying = audio.onwaiting = null;
    audio.pause();
    audio.removeAttribute('src');
    audio.load();
    document.body.classList.remove('playing');
}

function isLive() { return station.mode === 'live' && !fallback; }

function schedule() {
    const total = station.tracks.reduce((sum, track) => sum + track.duration, 0);
    let elapsed = Math.max(0, Date.now() / 1000 + clockOffset - station.start) % total;
    for (const [index, track] of station.tracks.entries()) {
        if (elapsed < track.duration) return {index, elapsed};
        elapsed -= track.duration;
    }
    return {index: 0, elapsed: 0};
}

function describe(index) {
    const track = station.tracks[index];
    byId('title').textContent = track ? track.title : station.name;
    const next = byId('next');
    next.hidden = !track || station.tracks.length < 2;
    if (!next.hidden) next.textContent = 'Далее · ' + station.tracks[(index + 1) % station.tracks.length].title;
    byId('progress').hidden = !track;
    byId('mode').textContent = isLive() ? 'Прямой эфир' : fallback ? 'Резервный плейлист' : 'Плейлист';
}

function start(index) {
    stop();
    requested = true;
    retry.hidden = true;
    const run = generation;
    byId('progress').value = 0;
    const live = isLive();
    const position = live ? {} : schedule();
    const selected = index ?? position.index;
    const track = station.tracks[selected];
    describe(selected);
    showStatus('Подключение…');
    function failed() {
        if (generation !== run) return;
        stop();
        if (live && station.fallback && station.tracks.length) {
            fallback = true;
            start();
        } else if (!live && ++failedTracks < station.tracks.length) {
            start((selected + 1) % station.tracks.length);
        } else if (live && attempts++ < 3) {
            showStatus('Восстанавливаем соединение…');
            reconnect = setTimeout(() => start(), attempts * 3000);
        } else {
            requested = false;
            retry.hidden = false;
            showStatus('Не удалось воспроизвести аудио');
        }
    }
    audio.onerror = failed;
    audio.onwaiting = () => {
        showStatus('Буферизация…');
        clearTimeout(waiting);
        waiting = setTimeout(failed, 15000);
    };
    audio.onplaying = () => {
        clearTimeout(waiting);
        attempts = failedTracks = 0;
        showStatus('Сейчас играет');
        retry.hidden = !fallback;
        retry.textContent = fallback ? 'Вернуться в прямой эфир' : 'Повторить подключение';
    };
    audio.onended = () => live ? failed() : start((selected + 1) % station.tracks.length);
    audio.onloadedmetadata = () => {
        if (!live && index === undefined && position.elapsed < audio.duration) audio.currentTime = position.elapsed;
    };
    audio.src = live ? station.stream : 'tracks/' + track.file;
    waiting = setTimeout(failed, 15000);
    audio.play().catch(error => {
        if (generation !== run) return;
        if (error.name !== 'NotAllowedError') return failed();
        stop();
        requested = false;
        showStatus('Нажмите «Слушать»');
    });
}

function tune() {
    fallback = false;
    attempts = failedTracks = 0;
    start();
}
play.onclick = () => {
    if (!requested) return tune();
    requested = false;
    stop();
    retry.hidden = true;
    showStatus('Остановлено');
};
audio.ontimeupdate = () => {
    if (Number.isFinite(audio.duration) && audio.duration > 0) byId('progress').value = audio.currentTime / audio.duration;
};

async function refresh() {
    if (fetching) return;
    fetching = true;
    try {
        const response = await fetch('status.php', {cache:'no-store', signal:AbortSignal.timeout(10000)});
        if (!response.ok) throw new Error();
        const data = await response.json();
        clockOffset = data.now - Date.now() / 1000;
        if (station?.revision === data.revision) return;
        const previous = station;
        if (!station) {
            let initial = data.volume;
            try { initial = localStorage.getItem('anime-radio-volume') ?? initial; } catch {}
            setVolume(initial);
        }
        station = data;
        document.title = data.name + ' · AnimeClub';
        byId('station').textContent = data.name;
        play.disabled = data.mode === 'off' || (data.mode === 'playlist' && !data.tracks.length);
        retry.hidden = true;
        if (play.disabled) {
            requested = fallback = false;
            stop();
            byId('mode').textContent = 'Вне эфира';
            byId('title').textContent = 'Эфир пока не начался';
            byId('progress').hidden = byId('next').hidden = true;
            showStatus('Станция на паузе');
        } else if (requested) {
            if (previous.mode !== data.mode || previous.start !== data.start ||
                previous.stream !== data.stream || previous.fallback !== data.fallback ||
                previous.tracks.map(t => t.file).join() !== data.tracks.map(t => t.file).join()) {
                tune();
            } else {
                describe(isLive() ? undefined : schedule().index);
                retry.hidden = !fallback;
            }
        } else {
            fallback = false;
            describe(isLive() ? undefined : schedule().index);
            showStatus('Нажмите «Слушать»');
        }
    } catch {
        if (!station) {
            retry.hidden = false;
            showStatus('Не удалось загрузить станцию');
        }
    } finally { fetching = false; }
}
retry.onclick = () => station ? tune() : refresh();
refresh();
setInterval(refresh, 15000);
setInterval(() => {
    if (station && !play.disabled && !requested && !isLive()) describe(schedule().index);
}, 1000);
