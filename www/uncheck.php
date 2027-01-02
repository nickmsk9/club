<?php
require_once("include/bittorrent.php");
global $redisCache, $lang;
dbconn();
loggedinorreturn();

header ("Content-Type: text/html; charset=" . $lang['language_charset']);
$torrent = isset($_POST["torrent"]) ? (int)$_POST["torrent"] : 0;
if (empty($torrent))
    die("Операция невозможна");

if(get_user_class() < UC_MODERATOR)
    die("Нет доступа");

$res = sql_query("SELECT modded,  modby ,owner FROM torrents WHERE id = ".sqlesc($torrent)) or sqlerr(__FILE__,__LINE__);
$row = mysqli_fetch_assoc($res);
if (!$row) {
    die("Раздача не найдена");
}

$moder = (int)$row['modby'];
if ($row["modded"] === "no")
    die("Раздача уже отправлена на проверку повторно !");

$redisCache->delete('torrent_' . $torrent);

sql_query("UPDATE torrents SET modded = 'no', modby = ' ', modname = ' ', modtime = ' ' WHERE id = ".sqlesc($torrent)) or sqlerr(__FILE__,__LINE__);
forgetReleaseBlocks();
if ($moder > 0) {
    sql_query("UPDATE users SET moderated = moderated - 1 WHERE id = ".sqlesc($moder)) or sqlerr(__FILE__,__LINE__);
}

print "Раздача отправлена на проверку !";


?>
