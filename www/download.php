<?php
declare(strict_types=1);
require_once __DIR__.'/include/bittorrent.php';
require_once __DIR__.'/include/tracker_files.php';

dbconn();
loggedinorreturn();
parked();
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    stderr($lang['error'], $lang['invalid_id']);
}
$uid = (int)$CURUSER['id'];
$user = $mysqli->query("SELECT id,LEAST(class,override_class) AS class,enabled,status,parked,passkey FROM users WHERE id=$uid")->fetch_assoc();
$row = $mysqli->query("SELECT owner,category,modded,banned,info_hash FROM torrents WHERE id=$id")->fetch_assoc();
if (!$user || !$row || $user['enabled'] !== 'yes' || $user['parked'] !== 'no'
    || $user['status'] !== 'confirmed' || !trackerAllowed($user + $CURUSER, $row)) {
    stderr('Ошибка', 'Раздача недоступна');
}
if ($user['passkey'] === '') {
    $key = bin2hex(random_bytes(16));
    $mysqli->query("UPDATE users SET passkey='$key' WHERE id=$uid AND passkey=''");
    $user['passkey'] = $mysqli->query("SELECT passkey FROM users WHERE id=$uid")->fetch_row()[0];
}
$dict = bdec_file("$torrent_dir/$id.torrent", $max_torrent_size);
try {
    $bytes = trackerDownload($dict ?? [], $row['info_hash'], $user['passkey']);
} catch (DomainException $e) {
    stderr('Ошибка', $e->getMessage());
}
$mysqli->query("UPDATE torrents SET hits=hits+1 WHERE id=$id");
header('Cache-Control: private, no-store');
header('Referrer-Policy: no-referrer');
header('Content-Type: application/x-bittorrent');
header('X-Content-Type-Options: nosniff');
header('Content-Disposition: attachment; filename="AnimeClub-'.$id.'.torrent"');
echo $bytes;
