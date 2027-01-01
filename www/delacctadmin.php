<?php

require "include/bittorrent.php";
dbconn();

if (!classAllows('remove'))
stderr($lang['error'], "Нет доступа.");

if ($_SERVER["REQUEST_METHOD"] == "POST")
{
if (!isset($_SESSION['remove_token']) || !is_string($_POST['token'] ?? null)
    || !hash_equals($_SESSION['remove_token'], $_POST['token'])) {
    stderr($lang['error'], 'Обновите форму удаления.');
}
$username = trim($_POST["username"]);

if (!$username)
  stderr($lang['error'], "Пожалуста заполняйте форму корректно.");

$res = sql_query("SELECT * FROM users WHERE username=" . sqlesc($username)) or sqlerr(__FILE__, __LINE__);
if (mysqli_num_rows($res) != 1)
  stderr($lang['error'], "Неверное имя пользователя. Проверьте введеные данные.");
$arr = mysqli_fetch_assoc($res);

if ($arr['class'] >= get_user_class()) stderr($lang['error'], 'Недостаточно прав.');
$id = $arr['id'];
$res = sql_query("DELETE FROM users WHERE id = $id AND class < ".(int)get_user_class()) or sqlerr(__FILE__, __LINE__);
if (mysqli_affected_rows($mysqli) != 1)
  stderr($lang['error'], "Невозможно удалить аккаунт.");
sql_query("DELETE FROM messages WHERE receiver = $id") or sqlerr(__FILE__,__LINE__);
sql_query("DELETE FROM friends WHERE userid = $id") or sqlerr(__FILE__,__LINE__);
sql_query("DELETE FROM friends WHERE friendid = $id") or sqlerr(__FILE__,__LINE__);
sql_query("DELETE FROM blocks WHERE userid = $id") or sqlerr(__FILE__,__LINE__);
sql_query("DELETE FROM blocks WHERE blockid = $id") or sqlerr(__FILE__,__LINE__);
sql_query("DELETE FROM peers WHERE userid = $id") or sqlerr(__FILE__,__LINE__);
stderr($lang['success'], "Аккаунт <b>$username</b> удален.");
}
stdhead("Удалить аккаунт");
?>
<h1>Удалить аккаунт</h1>
<table border=1 cellspacing=0 cellpadding=5>
<form method=post action=delacctadmin.php>
<?php $_SESSION['remove_token'] ??= bin2hex(random_bytes(32)); ?>
<input type="hidden" name="token" value="<?= $_SESSION['remove_token'] ?>">
<tr><td class=rowhead>Пользователь</td><td><input size=40 name=username></td></tr>

<tr><td colspan=2><input type=submit class=btn value='Удалить'></td></tr>
</form>
</table>
<?php
stdfoot();
?>