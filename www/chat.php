<?php
require_once __DIR__ . '/include/bittorrent.php';
dbconn();
header('Cache-Control: private, no-store');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json; charset=utf-8');
    require ROOT_PATH . 'include/torrentchat.php';
    require ROOT_PATH . 'include/chat_events.php';
    if (empty($CURUSER['id']) || $CURUSER['enabled'] !== 'yes') {
        chatError(401, 'Войдите на сайт для общения.');
    }
    if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'TorrentChat'
        || (int)($_POST['account'] ?? 0) !== (int)$CURUSER['id']) {
        chatError(403, 'Обновите страницу для продолжения.');
    }
    session_write_close();
    try {
        $mysqli->set_charset('utf8mb4');
        $data = torrentChat($CURUSER, $_POST);
        if (isset($_POST['subscribe'])) $data['push'] = chatSubscribe((int)$CURUSER['id']);
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    } catch (mysqli_sql_exception $e) {
        error_log('TorrentChat MySQL error ' . $e->getCode());
        chatError(503, 'Чат временно недоступен.');
    }
    exit;
}
loggedinorreturn();
stdhead('Чат');
echo '<div id="tc-page"></div>';
stdfoot();
