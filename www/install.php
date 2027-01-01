<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$config = $root . '/config/database.json';
$token = getenv('INSTALL_TOKEN');
if (!$token || is_file($config)) {
    http_response_code(404);
    exit;
}
header('Cache-Control: no-store');
header('Content-Type: text/html; charset=UTF-8');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!is_string($_POST['token'] ?? null) || !hash_equals($token, $_POST['token'])) {
        http_response_code(403);
        exit('Неверный ключ установки.');
    }
    $settings = array_intersect_key($_POST, array_flip(['host', 'port', 'name', 'user', 'password', 'charset']));
    if (count($settings) !== 6 || array_filter($settings, fn($v) => !is_string($v))
        || !filter_var($settings['port'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 65535]])
        || !in_array($settings['charset'], ['utf8mb4', 'utf8mb3'], true)) {
        http_response_code(400);
        exit('Проверьте параметры подключения.');
    }
    $lock = fopen($root . '/config/install.lock', 'c');
    if (!$lock || !flock($lock, LOCK_EX) || is_file($config)) {
        http_response_code(409);
        exit('Установка недоступна. Проверьте права на каталог config.');
    }
    $temp = null;
    try {
        $settings['port'] = (int) $settings['port'];
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        $db = new mysqli($settings['host'], $settings['user'], $settings['password'], $settings['name'], $settings['port']);
        $db->set_charset($settings['charset']);
        if ($db->query('SHOW FULL TABLES')->num_rows) {
            http_response_code(409);
            exit('Нужна пустая база. Существующие таблицы сохранены.');
        }
        $sql = file_get_contents($root . '/database/install.sql');
        if (!$sql) {
            throw new RuntimeException();
        }
        $temp = tempnam(dirname($config), 'install-');
        if (!$temp || dirname($temp) !== realpath(dirname($config))
            || !file_put_contents($temp, json_encode($settings, JSON_THROW_ON_ERROR))) {
            throw new RuntimeException();
        }
        $db->multi_query($sql);
        while ($db->more_results()) {
            $db->next_result();
        }
        if (!rename($temp, $config)) {
            throw new RuntimeException();
        }
        exit('Движок установлен. Откройте главную страницу.');
    } catch (Throwable $e) {
        http_response_code(500);
        echo 'Установка прервана (код ', (int) $e->getCode(), '). Проверьте подключение, права и состояние базы перед повтором.';
    } finally {
        if ($temp && is_file($temp)) {
            unlink($temp);
        }
    }
    exit;
}
?>
<!doctype html><html lang="ru"><meta charset="utf-8"><title>Установка AnimeClub</title>
<h1>Установка AnimeClub</h1><p>Укажите пустую базу MySQL и учётную запись с правами на создание таблиц.</p>
<form method="post">
<label>Ключ установки <input type="password" name="token" required></label><p>
<label>Сервер <input name="host" value="db" required></label>
<label>Порт <input type="number" name="port" value="3306" required></label><p>
<label>База данных <input name="name" value="555" required></label><p>
<label>Пользователь базы <input name="user" required></label>
<label>Пароль базы <input type="password" name="password"></label><p>
<label>Кодировка соединения <select name="charset"><option>utf8mb4</option><option>utf8mb3</option></select></label><p>
<button>Установить</button></form></html>
