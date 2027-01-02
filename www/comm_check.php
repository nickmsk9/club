<?php
require_once("include/bittorrent.php");
GLOBAL $redisCache;
dbconn();
loggedinorreturn();

header ("Content-Type: text/html; charset=" . $lang['language_charset']);
$torrent = (int)$_POST["torrent"];

$redisCache->delete('torrent_'.$torrent);

if (empty($torrent))
    die("Операция невозможна");
if($torrent){
@sql_query("UPDATE torrents SET checkcomm = 'yes' WHERE id = ".sqlesc($torrent)) or sqlerr(__FILE__,__LINE__);
print "<b>жди писем</b>";
} else die("Fuck You ! ^_^ ");
?>