<?php
require_once("include/bittorrent.php");
global $redisCache;
dbconn();
loggedinorreturn();


header ("Content-Type: text/html; charset=" . $lang['language_charset']);
// Use isset to avoid undefined index notice
$torrent = isset($_POST['torrent']) ? (int)$_POST['torrent'] : 0;
if (empty($torrent))
    die("Операция невозможна");

if(get_user_class() < UC_MODERATOR)
    die("Нет доступа");

$res = sql_query("SELECT modded, owner FROM torrents WHERE id = ".sqlesc($torrent)) or sqlerr(__FILE__,__LINE__);
$row = mysqli_fetch_assoc($res);

if ($row["modded"] == "yes")
    die("Раздача уже проверена");
$redisCache->delete('torrent_'.$torrent);
sql_query("UPDATE torrents SET modded = 'yes', modby = ".sqlesc($CURUSER["id"]).", modname = ".sqlesc($CURUSER["username"]).", modtime = '" . get_date_time() . "', added = ".sqlesc(time())." WHERE id = ".sqlesc($torrent)) or sqlerr(__FILE__,__LINE__);
forgetReleaseBlocks();
sql_query("UPDATE users SET moderated = moderated + 1 WHERE id = ".sqlesc($CURUSER["id"])) or sqlerr(__FILE__,__LINE__);
$res = sql_query("SELECT modby, modname FROM torrents WHERE id = ".sqlesc($torrent)) or sqlerr(__FILE__,__LINE__);
$row = mysqli_fetch_assoc($res);
$modby   = (int)$row['modby'];
$modname = htmlspecialchars($row['modname'], ENT_QUOTES);
print "<b>Проверен? </b> - <a href=\"user/id{$modby}\">{$modname}</a>";

?>