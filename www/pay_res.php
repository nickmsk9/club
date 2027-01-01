<?php
require "include/bittorrent.php";
global $mcache;
dbconn();
if (getip() !== '217.65.9.86') {
    die("hacking attempt!");
}
// регистрационная информация (пароль #2)
// registration info (password #2)
include ("pay_conf.php");
if (!$fk_merchant_key2) { http_response_code(503); exit; }

//установка текущего времени
//current date

$date=time();
$cred = $_POST['AMOUNT'] ?? null;
$order = $_POST['MERCHANT_ORDER_ID'] ?? null;
$signature = $_POST['SIGN'] ?? null;
if (!is_string($cred) || !preg_match('/^[0-9]{1,9}(?:\.[0-9]{1,2})?$/D', $cred) || (float)$cred <= 0
    || !is_string($order) || !preg_match('/^([1-9][0-9]*)-[0-9]+$/D', $order, $parts)
    || $parts[1] !== ($_POST['us_userid'] ?? null) || !is_string($signature)) {
    exit('NO');
}
$user_id = (int)$parts[1];
$hash = md5($fk_merchant_id.":".$cred.":".$fk_merchant_key2.":".$order);

if (hash_equals($hash, $signature)) {

// запись в файл информации о прведенной операции
// save order info to file
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$mysqli->begin_transaction();
try {
    $stmt = $mysqli->prepare("SELECT id FROM users WHERE id=? FOR UPDATE");
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    if (!$stmt->get_result()->fetch_row()) {
        $mysqli->rollback();
        exit('NO');
    }
    $stmt = $mysqli->prepare("SELECT id FROM pay WHERE order_uid=? AND order_num=? AND order_format='plus' LIMIT 1");
    $stmt->bind_param('is', $user_id, $order);
    $stmt->execute();
    if ($stmt->get_result()->fetch_row()) {
        $mysqli->rollback();
        exit('YES');
    }
    $description = "Пополнение счета Free-kassa.ru $cred руб";
    $stmt = $mysqli->prepare("INSERT INTO pay (order_num,order_summ,order_date,order_uid,order_format,order_desc) VALUES (?, ?, ?, ?, 'plus', ?)");
    $stmt->bind_param('ssiis', $order, $cred, $date, $user_id, $description);
    $stmt->execute();
    $stmt = $mysqli->prepare("UPDATE users SET bal = bal + ? WHERE id = ?");
    $stmt->bind_param('si', $cred, $user_id);
    $stmt->execute();
    $mysqli->commit();
} catch (Throwable $e) {
    $mysqli->rollback();
    http_response_code(500);
    exit('NO');
}
$body = "Пополнение счета на сумму - ".$_POST['AMOUNT']." руб n\ Пользователем - id $user_id";

send_mime_mail('AnimeClub Mail Robot',
               $SITEEMAIL,
               'AnimeClub Mail Robot',
               "webnetbt@gmail.com",
               'UTF8',  // кодировка, в которой находятся передаваемые строки
               'KOI8-R', // кодировка, в которой будет отправлено письмо
               'Осуществлен платеж ',
               $body,true);
 $mcache->delete_value('users_'.$user_id);
 echo 'YES';
 } else {
 
 echo 'NO';
 }
?>


