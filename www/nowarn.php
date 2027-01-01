<?php

require_once("include/bittorrent.php");
function bark($msg) {
    global $lang;
stdhead();
stdmsg($lang['error'], $msg);
stdfoot();
exit;
}
dbconn();
loggedinorreturn();
if(isset($_POST["nowarned"])&&($_POST["nowarned"]=="nowarned")){
//if (get_user_class() >= UC_SYSOP) {
if (!classAllows('warn') || get_user_class() < UC_MODERATOR)
stderr($lang['error'], "Отказано в доступе.");
{
if (empty($_POST["usernw"]) && empty($_POST["desact"]) && empty($_POST["delete"]))
bark("Вы должны выбрать пользователя для редактирования.");

if (!empty($_POST["usernw"]))
{
$msg = sqlesc("Ваше предупреждение снял " . $CURUSER['username'] . ".");
$added = sqlesc(get_date_time());
$userid = implode(", ", array_map('sqlesc', $_POST['usernw']));
//sql_query("INSERT INTO messages (sender, receiver, msg, added) VALUES (0, $userid, $msg, $added)") or sqlerr(__FILE__, __LINE__);

$rank = (int)get_user_class();
$note = sqlesc(date('Y-m-d') . " — Предупреждение снял {$CURUSER['username']}\n");
$do = "UPDATE users SET warned='no', warneduntil=NOW(), modcomment=CONCAT($note, COALESCE(modcomment, ''))
       WHERE class < $rank AND id IN ($userid)";
$res=sql_query($do);}

if (!empty($_POST["desact"]) && classAllows('users')){
$do="UPDATE users SET enabled='no' WHERE class < ".(int)get_user_class()." AND id IN (" . implode(", ", array_map('sqlesc', $_POST['desact']) ). ")";
$res=sql_query($do);}
}
}
header("Refresh: 0; url=warned.php");
?>