<?php
require_once("include/bittorrent.php");
GLOBAL $redisCache;
dbconn();

loggedinorreturn();


header ("Content-Type: text/html; charset=" . $lang['language_charset']);
$torrent = (int) $_POST["torrent"];
if (empty($torrent))
    die("Операция невозможна");

$redisCache->delete('torrent_'.$torrent);
@sql_query("UPDATE torrents SET checkcomm = 'no' WHERE id = ".sqlesc($torrent)) or sqlerr(__FILE__,__LINE__);
print "<b>вот и не буду</b>";

?>