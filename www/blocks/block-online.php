<?php
if (!defined('BLOCK_FILE')) {
    header("Location: ../index.php");
    exit;
}
require_once 'include/secrets.php'; // Подключаем файл с соединением

global $CURUSER, $lang, $mcache;
$content = '';
getlang('online');
$blocktitle = $lang['block_online'];

// Получение количества гостей онлайн с кэшированием
if (cache_check("guests_online", 300)) {
    // cache_read может вернуть старый массив, убедимся, что это целое число
    $cached = cache_read("guests_online");
    $guests_count = is_numeric($cached) ? (int)$cached : 0;
} else {
    $res = sql_query("SELECT COUNT(*) AS cnt FROM guests") or sqlerr(__FILE__, __LINE__);
    $row = mysqli_fetch_assoc($res);
    $guests_count = (int)$row['cnt'];
    cache_write("guests_online", $guests_count);
}
$guests_online = number_format($guests_count);

// Считаем активность на момент запроса, включая пользователей в режиме «Невидимка».
$cutoff = sqlesc(get_date_time(time() - 900));
$result = sql_query("SELECT id, username, class, warned, gender, enabled, parked, donor, hiden
    FROM users WHERE last_access >= $cutoff ORDER BY class DESC, username") or sqlerr(__FILE__, __LINE__);

$friend = array();
if ($CURUSER) {
    if (false === ($row = $mcache->get_value('user_f_' . $CURUSER['id']))) {
        $res = sql_query("SELECT f.friendid FROM friends AS f WHERE f.userid= " . $CURUSER['id'] . " AND f.status = 'yes'") or sqlerr(__FILE__, __LINE__);
        $cache = array();
        while ($row = mysqli_fetch_assoc($res))
            $cache[] = $row;
        $mcache->cache_value('user_f_' . $CURUSER['id'], $cache, 300);
        $row = $cache;
    }
    foreach ($row as $arr)
        $friend[$arr['friendid']] = $arr;
}

$total = $result->num_rows;
$title_who = [];
foreach ($result as $arr) {
    if ($arr['hiden'] !== 'no') {
        continue;
    }
    $uid = (int)$arr['id'];
    $label = get_user_class_color($arr['class'], htmlspecialchars_uni($arr['username'])) . get_user_icons($arr);
    if (isset($friend[$uid])) {
        $label = '<span style="background-color:#e4fcfc;">' . $label . '</span>';
    }
    $title_who[] = '<a href="/user/id' . $uid . '" class="online">' . $label . '</a>';
}

if ($title_who || !$total) {
    $summary = $total ? implode(", ", $title_who) : $lang['no_online_users'];
    $content .= '<table border="0" width="100%"><tr valign="middle"><td align="left" class="embedded">'
        . $summary . '<hr></td></tr></table>';
}
$totalu = $total + $guests_count;

$content .= "<table border=\"0\" width=\"100%\"><tr><td align=\"left\" class=\"embedded\">\n";
$content .= "<span class=\"stats-class-users\">{$lang['class_users']}: {$total}</span>&nbsp;|&nbsp;\n";
$content .= "<span class=\"stats-guests\">{$lang['guests']}: {$guests_online}</span>&nbsp;|&nbsp;\n";
$content .= "<span class=\"stats-total\">{$lang['total']}: {$totalu}</span></td></tr></table>\n";

?>
