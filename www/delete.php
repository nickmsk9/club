<?php
if ($_SERVER['REQUEST_METHOD'] != 'POST') die("Direct access to this file not allowed."); 
require_once("include/bittorrent.php");


function bark($msg) {
    global $lang;
  stdhead($lang['error']);
  stdmsg($lang['error'], $msg);
  stdfoot();
  exit;
}

if (!mkglobal("id"))
	bark("Нехватает данных");

$id = 0 + $id;
if (!$id)
	die();

dbconn();

loggedinorreturn();

$res = sql_query("SELECT name,owner,seeders,image1,tags FROM torrents WHERE id = $id");
$row = mysqli_fetch_array($res);
if (!$row)
	stderr($lang['error'],"Такого торрента не существует.");

if (!classAllows('delete', (int)$row['owner']))
	bark("Вы не владелец! Как такое могло произойти?\n");

$rt = 0 + $_POST["reasontype"];

if (!is_int($rt) || $rt < 1 || $rt > 5)
	bark("Неверная причина $rt.");

if (!isset($_SESSION['torrent_delete_token']) || !is_string($_POST['token'] ?? null)
    || !hash_equals($_SESSION['torrent_delete_token'], $_POST['token'])) {
    bark('Обновите страницу торрента.');
}
$reason = $_POST["reason"];

if ($rt == 1)
	$reasonstr = "Мертвый: 0 раздающих, 0 качающих = 0 пиров";
elseif ($rt == 2)
	$reasonstr = "Двойник" . ($reason[0] ? (": " . trim($reason[0])) : "!");
elseif ($rt == 3)
	$reasonstr = "Nuked" . ($reason[1] ? (": " . trim($reason[1])) : "!");
elseif ($rt == 4)
{
	if (!$reason[2])
		bark("Вы не написали пукт правил, которые этот торрент нарушил.");
  $reasonstr = "Нарушение правил: " . trim($reason[2]);
}
else
{
	if (!$reason[3])
		bark("Вы не написали причину, почему удаляете торрент.");
  $reasonstr = trim($reason[3]);
}

deletetorrent($id);

$tags = explode(",", $row["tags"]);

foreach ($tags as $tag) {
		@sql_query('UPDATE tags SET howmuch=howmuch-1 WHERE name LIKE CONCAT(\'%\', '.sqlesc($tag).', \'%\')') or sqlerr(__FILE__, __LINE__);
	}

forgetBlocks('tags');

write_log("Торрент $id ($row[name]) был удален пользователем $CURUSER[username] ($reasonstr)\n","F25B61","torrent");

stdhead("Торрент удален!");

if (isset($_POST["returnto"]))
	$ret = "<a href=\"" . htmlspecialchars($_POST["returnto"]) . "\">Назад</a>";
else
	$ret = "<a href=\"$DEFAULTBASEURL/\">На главную</a>";

?>
<h2>Торрент удален!</h2>
<p><?= $ret ?></p>
<?php

stdfoot();

?>