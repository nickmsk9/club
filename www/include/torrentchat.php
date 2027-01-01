<?php
if (!defined('IN_TRACKER')) {
    exit;
}

function chatError(int $code, string $message): never
{
    http_response_code($code);
    exit(json_encode(['error' => $message], JSON_UNESCAPED_UNICODE));
}

function torrentChat(array $user, array $request): array
{
    global $mysqli;
    $uid = (int)$user['id'];
    $view = $request['view'] ?? 'status';
    if ($view === 'theme') {
        $theme = $request['theme'] ?? '';
        if (!in_array($theme, ['classic', 'night', 'forest'], true)) {
            chatError(400, 'Выберите тему из списка.');
        }
        $mysqli->execute_query('INSERT INTO avps (arg,value_s) VALUES (?,?)
            ON DUPLICATE KEY UPDATE value_s=?', ["tc_theme_$uid", $theme, $theme]);
        return ['theme' => $theme];
    }
    $peer = (int)($request['peer'] ?? 0);
    $text = trim((string)($request['text'] ?? ''));
    $now = time();
    $after = max(0, (int)($request['after'] ?? 0));
    if (!in_array($view, ['status', 'contacts', 'room', 'private', 'news'], true)
        || ($view === 'private' && ($peer < 1 || $uid === $peer))) {
        chatError(400, 'Выберите собеседника.');
    }

    $contact = null;
    if ($view === 'private') {
        $contact = $mysqli->execute_query("SELECT username, acceptpms,
            EXISTS(SELECT 1 FROM friends WHERE userid=? AND friendid=? AND status='yes') AS friend
            FROM users WHERE id=? AND enabled='yes' AND status='confirmed'
            AND NOT EXISTS(SELECT 1 FROM blocks WHERE (userid=? AND blockid=?) OR (userid=? AND blockid=?))",
            [$peer, $uid, $peer, $uid, $peer, $peer, $uid])->fetch_assoc();
        if (!$contact) {
            chatError(403, 'Диалог недоступен.');
        }
    }

    if (isset($request['text'])) {
        if (!in_array($view, ['room', 'private'], true) || $text === '' || !mb_check_encoding($text, 'UTF-8')
            || mb_strlen($text, 'UTF-8') > 1000) {
            chatError(400, 'Введите сообщение длиной до 1000 символов.');
        }
        if ($user['chat_ban'] === 'yes' && ($user['chat_ban_until'] === '0000-00-00 00:00:00'
            || strtotime($user['chat_ban_until']) > $now)) {
            chatError(403, 'Отправка сообщений временно запрещена.');
        }
        if ($contact) {
            if ($user['class'] < UC_MODERATOR && ($contact['acceptpms'] === 'no'
                || ($contact['acceptpms'] === 'friends' && !$contact['friend']))) {
                chatError(403, 'Пользователь ограничил приём сообщений.');
            }
            $mysqli->execute_query('INSERT INTO cometchat (`from`,`to`,message,sent) VALUES (?,?,?,?)',
                [$uid, $peer, $text, $now]);
            chatNotify(["urn:club:chat:user:$peer", "urn:club:chat:user:$uid"]);
        } else {
            $mysqli->execute_query('INSERT INTO cometchat_chatroommessages (userid,chatroomid,message,sent) VALUES (?,2,?,?)',
                [$uid, $text, $now]);
            chatNotify(['urn:club:chat:room']);
        }
    }

    $result = [];
    if ($view === 'private') {
        $read = (int)($request['read'] ?? 0);
        if ($read > 0) {
            $mysqli->execute_query('UPDATE cometchat SET `read`=1 WHERE `to`=? AND `from`=? AND `read`=0 AND id<=?',
                [$uid, $peer, $read]);
            if ($mysqli->affected_rows) chatNotify(["urn:club:chat:user:$uid"]);
        }
        $result['name'] = $contact['username'];
        $result['messages'] = array_reverse($mysqli->execute_query(
            'SELECT id, `from` AS userid, message, sent, `read` FROM cometchat
             WHERE id>? AND ((`from`=? AND `to`=?) OR (`from`=? AND `to`=?)) ORDER BY id DESC LIMIT 60',
            [$after, $uid, $peer, $peer, $uid])->fetch_all(MYSQLI_ASSOC));
    } elseif ($view === 'room') {
        $result['messages'] = array_reverse($mysqli->execute_query(
            "SELECT m.id,m.userid,m.message,m.sent,u.username FROM cometchat_chatroommessages m
             JOIN users u ON u.id=m.userid WHERE m.chatroomid=2 AND m.id>? ORDER BY m.id DESC LIMIT 60", [$after])->fetch_all(MYSQLI_ASSOC));
    } elseif ($view === 'news') {
        $result['messages'] = $mysqli->query('SELECT id, subject, body, UNIX_TIMESTAMP(added) AS sent
            FROM news ORDER BY added DESC, id DESC LIMIT 20')->fetch_all(MYSQLI_ASSOC);
        foreach ($result['messages'] as &$item) {
            $formatted = format_comment($item['body']);
            $item['message'] = html_entity_decode(strip_tags(preg_replace('~<br\s*/?>~i', "\n", $formatted)),
                ENT_QUOTES | ENT_HTML5, 'UTF-8');
            unset($item['body']);
        }
        unset($item);
    }

    if (isset($request['appearance'])) {
        $result['theme'] = $mysqli->execute_query('SELECT value_s FROM avps WHERE arg=?',
            ["tc_theme_$uid"])->fetch_column() ?: 'classic';
    }
    $unreadFilter = 'FROM cometchat WHERE `to`=? AND `read`=0 AND NOT EXISTS
        (SELECT 1 FROM blocks b WHERE (b.userid=? AND b.blockid=cometchat.`from`)
        OR (b.userid=cometchat.`from` AND b.blockid=?))';
    if ($view !== 'contacts') {
        $result['unread'] = (int)$mysqli->execute_query("SELECT COUNT(*) $unreadFilter",
            [$uid, $uid, $uid])->fetch_row()[0];
        return $result;
    }
    $inbox = $mysqli->execute_query("SELECT `from` AS sender, COUNT(*) AS n $unreadFilter GROUP BY `from`",
        [$uid, $uid, $uid])->fetch_all(MYSQLI_ASSOC);
    $result['unread'] = array_sum(array_column($inbox, 'n'));
    $cutoff = get_date_time($now - 900);
    $result['contacts'] = $mysqli->execute_query("SELECT u.id,u.username,
        (u.hiden='no' AND u.last_access>=?) AS online,
        EXISTS(SELECT 1 FROM friends WHERE userid=? AND friendid=u.id AND status='yes') AS friend,
        recent.last_id
        FROM users u LEFT JOIN (
            SELECT IF(`from`=?,`to`,`from`) AS other_id, MAX(id) AS last_id
            FROM cometchat WHERE `from`=? OR `to`=? GROUP BY other_id
        ) recent ON recent.other_id=u.id
        WHERE u.id<>? AND u.enabled='yes' AND u.status='confirmed'
        AND NOT EXISTS(SELECT 1 FROM blocks b WHERE (b.userid=? AND b.blockid=u.id) OR (b.userid=u.id AND b.blockid=?))
        HAVING online OR friend OR last_id IS NOT NULL
        ORDER BY last_id DESC, online DESC, friend DESC, u.username LIMIT 150",
        [$cutoff, $uid, $uid, $uid, $uid, $uid, $uid, $uid])->fetch_all(MYSQLI_ASSOC);
    $counts = array_column($inbox, 'n', 'sender');
    foreach ($result['contacts'] as &$row) {
        $row['unread'] = (int)($counts[$row['id']] ?? 0);
        unset($row['last_id']);
    }
    return $result;
}
