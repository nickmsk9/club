<?php
require "include/bittorrent.php";

dbconn();
loggedinorreturn();
if (!classAllows('mass')) stderr($lang['error'], $lang['access_denied']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_SESSION['mass_token'])
    || !is_string($_POST['token'] ?? null) || !hash_equals($_SESSION['mass_token'], $_POST['token'])) {
    stderr($lang['error'], 'Обновите форму рассылки.');
}
$classes = $_POST['clases'] ?? [];
if (!is_array($classes) || !$classes || array_filter($classes, 'is_valid_user_class') !== $classes) {
    stderr($lang['error'], 'Проверьте выбранные классы.');
}
$recipients = implode(',', array_map('intval', $classes));

$sender_id = ($_POST['sender'] == 'system' ? 0 : $CURUSER['id']);
$dt = sqlesc(get_date_time());
$msg = $_POST['msg'];
if (!$msg)
stderr($lang['error'],"Пожалуста, введите сообщение!");

$subject = $_POST['subject'];
if (!$subject)
stderr($lang['error'],"Пожалуста, введите тему!");

sql_query("INSERT INTO messages (sender, receiver, added, msg, subject, spam)
    SELECT $sender_id, id, NOW(), ".sqlesc($msg).", ".sqlesc($subject).", 0
    FROM users WHERE class IN ($recipients)") or sqlerr(__FILE__, __LINE__);
$counter = mysqli_affected_rows($mysqli);
unset($_SESSION['mass_token']);
write_log("Массовое сообщение от пользователя $CURUSER[username]","FFAE00","tracker");

header("Refresh: 2; url=staffmess.php");

stderr("Успешно", "Отправлено $counter сообщений.");

?>