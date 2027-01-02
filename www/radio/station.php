<?php
const RADIO_DIR = __DIR__ . '/tracks/';
const RADIO_CONFIG = RADIO_DIR . 'station.json';

function radioSettings(): array
{
    if (!is_file(RADIO_CONFIG)) {
        return ['name'=>'Аниме Радио', 'mode'=>'live', 'stream'=>'https://ice5.somafm.com/groovesalad-128-mp3', 'fallback'=>true,
            'volume'=>60, 'tracks'=>[], 'revision'=>'initial', 'start'=>0];
    }
    return json_decode(file_get_contents(RADIO_CONFIG), true, 16, JSON_THROW_ON_ERROR);
}

function saveRadio(array $data, string $revision): void
{
    if (!is_array($data['tracks'] ?? null) || !array_is_list($data['tracks'])) {
        throw new RuntimeException('Плейлист не получен.');
    }
    $lock = fopen(RADIO_DIR . 'station.lock', 'c');
    if (!$lock || !flock($lock, LOCK_EX)) {
        throw new RuntimeException('Каталог радио недоступен для записи.');
    }
    try {
        $old = radioSettings();
        if ($old['revision'] !== $revision) {
            throw new RuntimeException('Настройки изменились. Обновите страницу.');
        }
        $tracks = [];
        foreach ($old['tracks'] as $track) {
            $tracks[$track['file']] = $track;
        }
        $ordered = [];
        foreach ($data['tracks'] as $item) {
            $file = $item['file'];
            if (!isset($tracks[$file]) || trim($item['title']) === '') {
                throw new RuntimeException('Проверьте названия и порядок треков.');
            }
            $ordered[] = ['file'=>$file, 'title'=>mb_substr(trim($item['title']), 0, 150), 'duration'=>$tracks[$file]['duration']];
            unset($tracks[$file]);
        }
        $mode = $data['mode'];
        $stream = trim($data['stream']);
        if (!in_array($mode, ['off','playlist','live'], true) || trim($data['name']) === '') {
            throw new RuntimeException('Укажите название и режим вещания.');
        }
        if (($mode === 'live' || $stream !== '') && (!filter_var($stream, FILTER_VALIDATE_URL)
            || parse_url($stream, PHP_URL_SCHEME) !== 'https' || parse_url($stream, PHP_URL_USER) !== null)) {
            throw new RuntimeException('Укажите прямой HTTPS-адрес аудиопотока.');
        }
        $new = ['name'=>mb_substr(trim($data['name']), 0, 60), 'mode'=>$mode, 'stream'=>$stream,
            'fallback'=>(bool)$data['fallback'], 'volume'=>max(0,min(100,(int)$data['volume'])),
            'tracks'=>$ordered, 'start'=>$old['start']];
        if ($mode !== $old['mode'] || array_column($ordered,'file') !== array_column($old['tracks'],'file')) {
            $new['start'] = time();
        }
        writeRadio($new);
        foreach ($tracks as $removed) {
            if (is_file(RADIO_DIR . $removed['file'])) {
                unlink(RADIO_DIR . $removed['file']);
            }
        }
    } finally {
        fclose($lock);
    }
}

function writeRadio(array $settings): void
{
    $settings['revision'] = bin2hex(random_bytes(12));
    $json = json_encode($settings, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    $temp = RADIO_CONFIG . '.tmp';
    if (file_put_contents($temp, $json) !== strlen($json) || !rename($temp, RADIO_CONFIG)) {
        throw new RuntimeException('Ошибка записи настроек радио.');
    }
}
