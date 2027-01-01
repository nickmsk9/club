<?php
require_once("include/bittorrent.php");

$logFile = ROOT_PATH . "logs/login_debug.log";
function write_debug_log($message) {
    global $logFile;
    $timestamp = date('[Y-m-d H:i:s]');
    file_put_contents($logFile, "$timestamp $message\n", FILE_APPEND);
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Location: /', true, 303);
    exit;
}

// 1. Проверка данных формы
$username = isset($_POST['username']) ? trim((string)$_POST['username']) : '';
$username = preg_replace('/[\x00-\x1F\x7F]/u', '', $username);
$password = isset($_POST['password']) ? (string)$_POST['password'] : '';

if ($username === '' || $password === '') {
    header('Location: /login.php', true, 303);
    exit;
}

dbconn();

function bark($text = "Имя пользователя или пароль неверны") {
    write_debug_log("Остановка авторизации: $text");
    stderr("Ошибка входа", $text);
}

// Для входа всегда нужны актуальные данные учётной записи.
$stmt = $mysqli->prepare("SELECT id, passhash, secret, enabled, status, last_login, language, ip FROM users WHERE username = ?");
$stmt->bind_param('s', $username);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
if (!$row) {
    bark("Вы не зарегистрированы в системе.");
}
$mcache->delete_value('users_' . $row['id']);

// 5. Проверка частоты логина
sql_query("UPDATE users SET last_login=NOW() WHERE id = {$row['id']} LIMIT 1");
$ip = getip();
$msg = "Попытка входа с IP $ip";
write_debug_log("IP: $ip | Статус: {$row['status']} | Enabled: {$row['enabled']}");

if (time() - strtotime($row["last_login"]) < 5) {
    sql_query("INSERT INTO messages (poster, sender, receiver, added, msg, subject) VALUES(0, 0, {$row['id']}, '" . get_date_time() . "', " . sqlesc($msg) . ", 'Повторный вход')");
    bark("Последняя попытка входа менее 5 секунд назад.");
}

// 6. Статус
if ($row["status"] == 'pending') {
    bark("Аккаунт не активирован.");
}

// 7. Проверка пароля
$expected = md5($row["secret"] . $password . $row["secret"]);

if ($row["passhash"] !== $expected) {
    sql_query("INSERT INTO messages (poster, sender, receiver, added, msg, subject) VALUES(0, 0, {$row['id']}, '" . get_date_time() . "', " . sqlesc($msg) . ", 'Неверный пароль')");
    bark("Неверный пароль.");
}

// 8. Отключён?
if ($row["enabled"] == "no") {
    bark("Этот аккаунт отключен.");
}

// 9. Проверка IP и пиров
$peers = sql_query("SELECT COUNT(*) FROM peers WHERE userid = {$row['id']}");
$num = mysqli_fetch_row($peers);
write_debug_log("Пиров: {$num[0]} | IP в БД: {$row['ip']}");

if ($num[0] > 0 && $row['ip'] !== $ip && $row['ip']) {
    bark("Пользователь уже активен с другого IP.");
}

// 10. Очистка старых куки
setcookie('uid', '', time() - 3600, '/');
setcookie('pass', '', time() - 3600, '/');
setcookie('lang', '', time() - 3600, '/');
write_debug_log("Старые куки удалены");

// 11. Установка новых куки
logincookie($row['id'], $row['passhash'], $row['language']);
write_debug_log("Куки установлены: uid={$row['id']}, lang={$row['language']}");

// 12. Успешный логин
write_debug_log("Успешный вход: пользователь ID {$row['id']} ($username)");

// После POST открываем локальную страницу отдельным GET.
$returnTo = $_POST['returnto'] ?? '';
if (!is_string($returnTo) || !preg_match('~^/?[a-zA-Z0-9_-]+\.php(?:\?[^\x00-\x20\x7f#]*)?$~D', $returnTo)
    || preg_match('~^/?(?:takelogin|login|logout)\.php~i', $returnTo)) {
    $returnTo = '';
}
header('Location: /' . ltrim($returnTo, '/'), true, 303);
exit;
