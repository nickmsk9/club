<?php
if (!defined('BLOCK_FILE')) {
    exit;
}
global $lang;
getlang('stats');
$blocktitle = $lang['black_stats'];
$stats = blockCached('stats', 60, static function () {
    $users = sql_query("SELECT COUNT(IF(enabled='yes',1,NULL)) AS registered,
        COUNT(IF(status='confirmed' AND added>=CURDATE(),1,NULL)) AS today,
        COUNT(IF(gender='1',1,NULL)) AS male, COUNT(IF(gender='2',1,NULL)) AS female,
        COUNT(IF(class=".UC_UPLOADER.",1,NULL)) AS uploaders,
        COUNT(IF(class=".UC_VIP.",1,NULL)) AS vip, COUNT(IF(class=".UC_VIP_P.",1,NULL)) AS premium,
        COALESCE(SUM(uploaded + downloaded),0) AS traffic FROM users")->fetch_assoc();
    $files = sql_query("SELECT COUNT(*) AS torrents, COALESCE(SUM(size),0) AS bytes FROM torrents")->fetch_assoc();
    $peers = sql_query("SELECT COUNT(*) AS peers, COUNT(DISTINCT userid) AS connected,
        COUNT(IF(seeder='yes',1,NULL)) AS seeds, COUNT(IF(seeder='no',1,NULL)) AS leeches
        FROM peers WHERE last_action >= ".deadtime())->fetch_assoc();
    return $users + $files + $peers + ['updated' => time()];
});

$ratio = $stats['leeches'] ? round(100 * $stats['seeds'] / $stats['leeches']) . '%' : '—';
$rows = [
    [$lang['st_users'], number_format($stats['registered']).' (+'.$stats['today'].')', $lang['st_files'], $stats['torrents']],
    ['Парней', $stats['male'], $lang['st_peers'], $stats['peers']],
    ['Девушек', $stats['female'], $lang['st_seeders'], $stats['seeds']],
    [$lang['st_users_uploaders'], $stats['uploaders'], $lang['st_leechers'], $stats['leeches']],
    ['VIP', $stats['vip'].' (+'.$stats['premium'].')', $lang['st_reting'], $ratio],
    [$lang['st_total_trafic'], mksize($stats['traffic']), $lang['st_total_size'], mksize($stats['bytes'])],
];
$content = '<table width="100%" cellspacing="0" cellpadding="5">';
foreach ($rows as [$left, $value, $right, $other]) {
    $content .= "<tr><td class='rowhead'>$left</td><td>$value</td><td class='rowhead'>$right</td><td>$other</td></tr>";
}
$content .= '<tr><td colspan="4">Обновлено в ' . date('H:i:s', $stats['updated']) . '</td></tr></table>';
if (get_user_class() >= UC_UPLOADER) {
    $load = blockCached('load:' . gethostname(), 15, static fn() => (float)get_server_load());
    $content .= '<p>Средняя нагрузка (LA) — ' . $load . '. Пользователей на трекере — ' . $stats['connected'] . '.</p>';
}
