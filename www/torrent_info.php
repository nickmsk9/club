<?php


require "include/bittorrent.php";
require_once __DIR__.'/include/tracker_protocol.php';

dbconn();
loggedinorreturn();
parked();
$id = (int)($_GET['id'] ?? 0);
$row = $mysqli->query("SELECT name,owner,category,banned,modded,info_hash FROM torrents WHERE id=$id")->fetch_assoc();
if (!$row || $CURUSER['enabled'] !== 'yes' || $CURUSER['status'] !== 'confirmed'
    || !trackerAllowed($CURUSER,$row)) {
    httperr();
}
$dict = bdec_file("$torrent_dir/$id.torrent", $max_torrent_size);
$info = $dict['value']['info'] ?? null;
if (!$info || sha1($info['string']) !== $row['info_hash']) {
    httperr();
}
stdhead("Данные о торренте");
begin_main_frame();
echo '<h2>'.htmlspecialchars($row['name']).'</h2>';
echo '<p>Info hash <code>'.htmlspecialchars($row['info_hash']).'</code></p>';
echo '<p>Приватная раздача — '.(($info['value']['private']['value'] ?? '') === '1' ? 'да' : 'нет').'</p>';
echo '<p>Размер части — '.(int)($info['value']['piece length']['value'] ?? 0).' байт</p>';
echo '<p>Количество частей — '.intdiv(strlen($info['value']['pieces']['value'] ?? ''),20).'</p>';
$uid = (int)$CURUSER['id'];
$days = $mysqli->query("SELECT day_utc, uploaded, downloaded, charged, seed_seconds, completions
    FROM tracker_daily WHERE userid=$uid AND torrent=$id ORDER BY day_utc DESC LIMIT 30");
if ($days->num_rows) {
    echo '<h3>Моя статистика за последние 30 активных дней</h3>';
    echo '<table><tr><th>Дата UTC</th><th>Отдано</th><th>Скачано</th><th>Учтено в рейтинге</th>'
        .'<th>Время сидирования</th><th>Завершено</th></tr>';
    foreach ($days as $day) {
        echo '<tr><td>'.$day['day_utc'].'</td><td>'.mksize($day['uploaded']).'</td><td>'
            .mksize($day['downloaded']).'</td><td>'.mksize($day['charged']).'</td><td>'
            .mkprettytime($day['seed_seconds']).'</td><td>'.$day['completions'].'</td></tr>';
    }
    echo '</table>';
}
function showTorrentNode(array $node, string $label): void
{
    $title = htmlspecialchars($label, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    if (is_array($node['value'])) {
        echo '<details><summary>'.$title.' ('.count($node['value']).')</summary><ul>';
        foreach ($node['value'] as $key => $child) {
            echo '<li>';
            showTorrentNode($child, (string)$key);
            echo '</li>';
        }
        echo '</ul></details>';
    } else {
        $value = $label === 'pieces' ? bin2hex(substr($node['value'],0,20)).'…' : $node['value'];
        echo $title.' — '.htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
showTorrentNode($info,'info');
end_main_frame();
stdfoot();
