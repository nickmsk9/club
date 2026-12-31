<?php
declare(strict_types=1);

require_once __DIR__ . '/tracker_protocol.php';
require_once __DIR__ . '/class/class.mcache.php';

function trackerQuery(mysqli $db, string $sql, array $params = []): ?mysqli_result
{
    $stmt = $db->prepare($sql);
    if ($params) {
        $stmt->bind_param(implode('', array_map(fn($v) => is_int($v) ? 'i' : 's', $params)), ...$params);
    }
    $stmt->execute();
    return $stmt->get_result() ?: null;
}

function trackerUser(mysqli $db, string $key, string $ip, bool $lock): array
{
    $rows = trackerQuery($db, "SELECT id, LEAST(class,override_class) AS class, uploaded, downloaded, enabled, parked, status, passkey_ip
        FROM users WHERE passkey=? AND BINARY passkey=? LIMIT 2".($lock ? ' FOR UPDATE' : ''), [$key,$key]);
    $user = $rows->fetch_assoc();
    if ($rows->num_rows !== 1 || $user['enabled'] !== 'yes' || $user['parked'] !== 'no'
        || $user['status'] !== 'confirmed'
        || ($user['passkey_ip'] !== '' && trackerAddress($user['passkey_ip']) !== $ip)) {
        throw new DomainException('Access denied');
    }
    return $user;
}

function trackerScrape(mysqli $db, array $user, array $hashes, int $cutoff): string
{
    $marks = implode(',', array_fill(0, count($hashes), '?'));
    $rows = trackerQuery($db, "SELECT info_hash,owner,banned,modded,category,times_completed,
        (SELECT COUNT(*) FROM peers WHERE torrent=t.id AND last_action>=? AND seeder='yes') seeds,
        (SELECT COUNT(*) FROM peers WHERE torrent=t.id AND last_action>=? AND seeder='no') leeches
        FROM torrents t WHERE info_hash IN ($marks) ORDER BY info_hash", [$cutoff,$cutoff,...$hashes]);
    $out = 'd5:filesd';
    foreach ($rows as $t) {
        if (trackerAllowed($user, $t)) {
            $out .= benc_str(hex2bin($t['info_hash'])).'d8:complete'.benc_int($t['seeds'])
                .'10:downloaded'.benc_int($t['times_completed']).'10:incomplete'.benc_int($t['leeches']).'e';
        }
    }
    return $out.'ee';
}

function trackerLimit(array $user): int
{
    $gb = $user['uploaded'] / 1073741824;
    $ratio = $user['downloaded'] ? $user['uploaded'] / $user['downloaded'] : 1;
    return match (true) {
        $user['class'] >= UC_VIP_P => PHP_INT_MAX,
        $ratio < 0.25 => 0,
        $ratio < 0.5 || $gb < 5 => 2,
        $ratio < 0.65 || $gb < 6.5 => 3,
        $ratio < 0.8 || $gb < 8 => 4,
        $ratio < 0.95 || $gb < 9.5 => 5,
        $ratio <= 1 || $gb < 12 => 6,
        $ratio > 1.3 || $gb > 100 => 100,
        default => 25,
    };
}

// Both address families share a single high-water mark per client.
function trackerAnnounce(mysqli $db, CACHE $cache, string $key, string $ip, array $q, int $interval): string
{
    $db->begin_transaction();
    try {
        $user = trackerUser($db, $key, $ip, true);
        $uid = $user['id'];
        $t = trackerQuery($db, 'SELECT id,owner,category,banned,modded,free FROM torrents WHERE info_hash=? FOR UPDATE',
            [bin2hex($q['info_hash'])])->fetch_assoc();
        if (!$t || !trackerAllowed($user, $t)) {
            throw new DomainException('Torrent unavailable');
        }
        $id = $t['id'];
        $now = time();
        $cutoff = $now - (int)($interval * 1.3);
        $session = [$id,$uid,bin2hex($q['peer_id'])];
        $peer = trackerQuery($db, 'SELECT * FROM peers WHERE torrent=? AND userid=? AND peer_id=UNHEX(?) FOR UPDATE',
            $session)->fetch_assoc();
        if ($peer && $peer['last_action'] < $cutoff) {
            trackerQuery($db, 'DELETE FROM peers WHERE id=?', [$peer['id']]);
            $peer = null;
        }
        $stop = $q['event'] === 'stopped';
        $v6 = str_contains($ip, ':');
        $seen = $v6 ? 'seen6' : 'seen4';
        if ($peer && $q['event'] === '' && $peer[$seen] > $now - 10) {
            throw new DomainException('Announce too soon');
        }
        $seed = $q['left'] === 0 ? 'yes' : 'no';
        if (!$stop && $seed === 'no' && (!$peer || $peer['seeder'] === 'yes') && $user['class'] < UC_VIP_P) {
            $active = trackerQuery($db, "SELECT COUNT(*) FROM peers WHERE userid=? AND seeder='no' AND last_action>=?",
                [$uid,$cutoff])->fetch_row()[0];
            if ($active >= trackerLimit($user)) {
                throw new DomainException('Download limit reached');
            }
        }

        $up = $down = $seconds = 0;
        $completed = $peer && !$peer['finishedat'] && $peer['seeder'] === 'no' && $seed === 'yes';
        $agent = substr(preg_replace('/[^ -~]/', '', $_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 60);
        if ($peer) {
            $up = max(0, $q['uploaded'] - $peer['uploaded']);
            $down = max(0, $q['downloaded'] - $peer['downloaded']);
            $elapsed = max(0, $now - $peer['last_action']);
            $seconds = $peer['seeder'] === 'yes' ? $elapsed : 0;
            if ($q['event'] !== 'started' || $elapsed < 10) {
                $q['uploaded'] = max($peer['uploaded'], $q['uploaded']);
                $q['downloaded'] = max($peer['downloaded'], $q['downloaded']);
            }
            $rate = intdiv($up, $elapsed + 1);
            if ($rate > (int)(getenv('TRACKER_ALERT_BYTES_PER_SECOND') ?: 2097152)) {
                trackerQuery($db, 'INSERT INTO cheaters (added,userid,client,rate,beforeup,upthis,timediff,userip,torrentid)
                    VALUES (?,?,?,?,?,?,?,?,?)', [$now,$uid,$agent,$rate,$user['uploaded'],$up,$elapsed,$ip,$id]);
            }
        }
        if ($stop && $peer) {
            trackerQuery($db, 'DELETE FROM peers WHERE id=?', [$peer['id']]);
        } elseif (!$stop) {
            $address = $v6 ? 'ipv6=?, port6=?, seen6=?' : 'ip=?, port=?, seen4=?';
            $values = [$ip,$q['port'],$now,$q['uploaded'],$q['downloaded'],$up,$down,$q['left'],$seed,
                $agent,$now,$peer['last_action'] ?? 0,$completed ? $now : ($peer['finishedat'] ?? 0)];
            $set = "$address, uploaded=?, downloaded=?, uploadoffset=?, downloadoffset=?, to_go=?,
                seeder=?, agent=?, last_action=?, prev_action=?, finishedat=?";
            if ($peer) {
                trackerQuery($db, "UPDATE peers SET $set WHERE id=?", [...$values,$peer['id']]);
            } else {
                $other = $v6 ? "ip='', port=?" : "ipv6='', port6=?";
                trackerQuery($db, "INSERT INTO peers SET $set, $other, torrent=?, userid=?, peer_id=UNHEX(?),
                    started=?, connectable='no'", [...$values,$v6 ? $q['port'] : 0,...$session,$now]);
            }
        }

        if ($peer || !$stop) {
            $percent = (int)$user['class'] === UC_VIP_P ? 0 : 100 - min(100, $t['free']);
            $charged = intdiv($down, 100)*$percent + intdiv(($down % 100)*$percent, 100);
            if ($up || $charged) {
                trackerQuery($db, 'UPDATE users SET uploaded=uploaded+?, downloaded=downloaded+? WHERE id=?',
                    [$up,$charged,$uid]);
            }
            $seeding = trackerQuery($db, "SELECT 1 FROM peers WHERE torrent=? AND userid=? AND seeder='yes'
                AND last_action>=? LIMIT 1", [$id,$uid,$cutoff])->num_rows ? 'yes' : 'no';
            trackerQuery($db, "INSERT INTO snatched (torrent,userid,port,uploaded,downloaded,seeder,finished,connectable)
                VALUES (?,?,?,?,?,?,?,'no') ON DUPLICATE KEY UPDATE uploaded=uploaded+?,downloaded=downloaded+?,
                port=?,seeder=?,finished=IF(?,'yes',finished),connectable='no'",
                [$id,$uid,$q['port'],$up,$down,$seeding,$completed ? 'yes' : 'no',$up,$down,$q['port'],$seeding,(int)$completed]);
            if ($up || $down || $seconds || $completed) {
                $delta = [$up,$down,$charged,$seconds,(int)$completed];
                trackerQuery($db, 'INSERT INTO tracker_daily (day_utc,userid,torrent,uploaded,downloaded,charged,seed_seconds,completions)
                    VALUES (?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE uploaded=uploaded+?,downloaded=downloaded+?,
                    charged=charged+?,seed_seconds=seed_seconds+?,completions=completions+?',
                    [gmdate('Y-m-d',$now),$uid,$id,...$delta,...$delta]);
            }
        }
        [$seeds,$leeches] = trackerQuery($db, "SELECT COUNT(IF(seeder='yes',1,NULL)), COUNT(IF(seeder='no',1,NULL))
            FROM peers WHERE torrent=? AND last_action>=?", [$id,$cutoff])->fetch_row();
        trackerQuery($db, "UPDATE torrents SET seeders=?,leechers=?,times_completed=times_completed+?,
            last_action=IF(?, ?, last_action),visible=IF(?,'yes',visible) WHERE id=?",
            [$seeds,$leeches,(int)$completed,(int)($seed === 'yes' && !$stop),$now,$seeds,$id]);
        $db->commit();
    } catch (Throwable $e) {
        $db->rollback();
        throw $e;
    }

    $rows = [];
    $cacheKey = "tracker:peers:$id:".bin2hex($q['info_hash']);
    if (!$peer || $stop || $seed !== $peer['seeder'] || $peer[$v6 ? 'ipv6' : 'ip'] !== $ip
        || $peer[$v6 ? 'port6' : 'port'] !== $q['port']) {
        $cache->delete_value($cacheKey);
        $cache->delete_value($cacheKey.':leech');
    }
    if ($q['numwant']) {
        $filter = '';
        if ($seed === 'yes') {
            $filter = " AND seeder='no'";
            $cacheKey .= ':leech';
        }
        $rows = $cache->get_value($cacheKey);
        if (!is_array($rows)) {
            $rows = trackerQuery($db, 'SELECT userid,peer_id,ip,ipv6,port,port6,seen4,seen6,seeder
                FROM peers WHERE torrent=? AND last_action>=?'.$filter.' ORDER BY last_action DESC LIMIT 500',
                [$id,$cutoff])->fetch_all(MYSQLI_ASSOC);
            $cache->cache_value($cacheKey, $rows, 15);
        }
        shuffle($rows);
    }
    return trackerResponse($q,$rows,$uid,$cutoff,$interval,$seeds,$leeches);
}
