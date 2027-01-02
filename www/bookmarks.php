<?php
require_once("include/bittorrent.php");


dbconn(false);
getlang();
loggedinorreturn();

stdhead("Закладки");
begin_main_frame();
$userId = (int)$CURUSER['id'];
$visible = get_user_class() >= UC_MODERATOR ? '1' : "(torrents.modded <> 'no' OR torrents.owner = $userId)";
$from = "FROM bookmarks JOIN torrents ON bookmarks.torrentid = torrents.id WHERE bookmarks.userid = $userId AND $visible";
$count = (int)sql_query("SELECT COUNT(*) $from")->fetch_row()[0];

if (!$count) {
	stdmsg($lang['error'], "У Вас нету закладок !", 'error');
} else {
?>
<table class="embedded" cellspacing="0" cellpadding="5" width="100%">
<tr><td class="colhead" align="center" colspan="12">Список закладок</td></tr>
<?php

$columns = [3 => 'comments', 5 => 'size', 7 => 'seeders', 8 => 'leechers', 9 => 'owner_name'];
$sort = (int)($_GET['sort'] ?? 0);
$column = $columns[$sort] ?? 'added';
$direction = ($_GET['type'] ?? '') === 'asc' ? 'asc' : 'desc';
[$pagertop, $pagerbottom, $limit] = pager(25, $count, "bookmarks.php?sort=$sort&amp;type=$direction&amp;");
$res = sql_query("SELECT bookmarks.id AS bookmarkid, torrents.id, torrents.name, torrents.comments,
    torrents.leechers, torrents.seeders, torrents.owner, torrents.image1, torrents.owner_name,
    torrents.owner_class, torrents.tags, torrents.modded, torrents.size, torrents.times_completed,
    torrents.category $from ORDER BY torrents.$column $direction, bookmarks.id DESC $limit")
    or sqlerr(__FILE__, __LINE__);

print("<tr><td class=\"index\" colspan=\"12\">");
print($pagertop);
print("</td></tr>");
bookmarktable($res);
print("<tr><td class=\"index\" colspan=\"12\">");
print($pagerbottom);
print("</td></tr>");
print("</table>");
}
end_main_frame();
stdfoot();

?>