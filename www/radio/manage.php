<?php
require dirname(__DIR__) . '/include/bittorrent.php';
require __DIR__ . '/station.php';
dbconn(false);
header('Content-Type: application/json; charset=utf-8');
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || get_user_class() < UC_ADMINISTRATOR || !classAllows('admin')
    || !isset($_SESSION['radio_token']) || !hash_equals($_SESSION['radio_token'], $_SERVER['HTTP_X_RADIO_TOKEN'] ?? '')) {
    http_response_code(403);
    exit(json_encode(['error'=>'Обновите страницу админки.']));
}

function uploadRadioTrack(): void
{
    $offset = (int)($_GET['offset'] ?? -1);
    $part = sys_get_temp_dir() . '/club-radio-' . hash('sha256', $_SESSION['radio_token']);
    if ($offset === 0 && is_file($part)) unlink($part);
    $chunk = file_get_contents('php://input', false, null, 0, 1048577);
    if ($offset !== (is_file($part) ? filesize($part) : 0) || !$chunk || strlen($chunk) > 1048576
        || $offset + strlen($chunk) > 64*1024*1024 || file_put_contents($part,$chunk,FILE_APPEND) !== strlen($chunk)) {
        throw new RuntimeException('Загрузка прервалась. Выберите файл заново.');
    }
    if (empty($_GET['last'])) return;
    try {
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($part);
        $extensions = ['audio/mpeg'=>'mp3','audio/mp4'=>'m4a','audio/x-m4a'=>'m4a','audio/ogg'=>'ogg','audio/x-wav'=>'wav','audio/wav'=>'wav'];
        $duration = (float)($_GET['duration'] ?? 0);
        if (!isset($extensions[$mime]) || !is_finite($duration) || $duration < 1 || $duration > 14400) {
            throw new RuntimeException('Проверьте формат и длительность файла.');
        }
        $lock = fopen(RADIO_DIR . 'station.lock', 'c');
        if (!$lock || !flock($lock, LOCK_EX)) throw new RuntimeException('Ошибка записи плейлиста.');
        $radio = radioSettings();
        if ($radio['revision'] !== ($_GET['revision'] ?? '')) {
            throw new RuntimeException('Обновите страницу. Плейлист изменился.');
        }
        $file = bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
        if (!rename($part, RADIO_DIR . $file)) throw new RuntimeException('Не удалось сохранить аудио.');
        $radio['start'] = time();
        $radio['tracks'][] = ['file'=>$file, 'title'=>mb_substr(trim($_GET['title'] ?? '') ?: 'Трек',0,150), 'duration'=>$duration];
        try {
            writeRadio($radio);
        } catch (Throwable $e) {
            unlink(RADIO_DIR . $file);
            throw $e;
        }
    } finally {
        if (is_file($part)) unlink($part);
        if (isset($lock) && is_resource($lock)) fclose($lock);
    }
}

try {
    if (isset($_GET['offset'])) {
        uploadRadioTrack();
    } else {
        $data = json_decode(file_get_contents('php://input'), true, 16, JSON_THROW_ON_ERROR);
        saveRadio($data, $data['revision']);
    }
    echo json_encode(radioSettings(), JSON_THROW_ON_ERROR);
} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode(['error'=>$e instanceof RuntimeException ? $e->getMessage() : 'Не удалось обработать запрос.']);
}
