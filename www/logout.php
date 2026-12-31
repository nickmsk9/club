<?php
require_once("include/bittorrent.php");
dbconn();
// Обычные просмотры обновляют last_access с интервалом до 150 секунд.
if (!empty($CURUSER['id'])) {
    sql_query("UPDATE users SET last_access = " . sqlesc(get_date_time()) . " WHERE id = " . (int)$CURUSER['id']);
    forgetBlocks('online', 'today:' . date('Ymd'));
}
logoutcookie();
header("Location: $DEFAULTBASEURL/");
exit;