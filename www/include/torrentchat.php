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
    $peer = (int)($request['peer'] ?? 0);
    $text = trim((string)($request['text'] ?? ''));
    $now = time();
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
            forgetBlocks("tc:inbox:$peer");
        } else {
            $mysqli->execute_query('INSERT INTO cometchat_chatroommessages (userid,chatroomid,message,sent) VALUES (?,2,?,?)',
                [$uid, $text, $now]);
            forgetBlocks('tc:room:2');
        }
    }

    $result = [];
    if ($view === 'private') {
        $read = (int)($request['read'] ?? 0);
        if ($read > 0) {
            $mysqli->execute_query('UPDATE cometchat SET `read`=1 WHERE `to`=? AND `from`=? AND `read`=0 AND id<=?',
                [$uid, $peer, $read]);
            forgetBlocks("tc:inbox:$uid");
        }
        $result['name'] = $contact['username'];
        $result['messages'] = array_reverse($mysqli->execute_query(
            'SELECT id, `from` AS userid, message, sent FROM cometchat
             WHERE (`from`=? AND `to`=?) OR (`from`=? AND `to`=?) ORDER BY id DESC LIMIT 60',
            [$uid, $peer, $peer, $uid])->fetch_all(MYSQLI_ASSOC));
    } elseif ($view === 'room') {
        $result['messages'] = array_reverse(blockRows('tc:room:2', 5,
            "SELECT m.id,m.userid,m.message,m.sent,u.username FROM cometchat_chatroommessages m
             JOIN users u ON u.id=m.userid WHERE m.chatroomid=2 ORDER BY m.id DESC LIMIT 60"));
    } elseif ($view === 'news') {
        $result['messages'] = $mysqli->execute_query("SELECT id,announcement AS message,`time` AS sent
            FROM cometchat_announcements WHERE `to` IN ('0','all',?) ORDER BY id DESC LIMIT 20",
            [(string)$uid])->fetch_all(MYSQLI_ASSOC);
    }

    $inbox = blockRows("tc:inbox:$uid", 5, "SELECT `from` AS sender, COUNT(*) AS n FROM cometchat
        WHERE `to`=$uid AND `read`=0 AND NOT EXISTS (SELECT 1 FROM blocks b
        WHERE (b.userid=$uid AND b.blockid=cometchat.`from`) OR (b.userid=cometchat.`from` AND b.blockid=$uid))
        GROUP BY `from`");
    $result['unread'] = array_sum(array_column($inbox, 'n'));
    if ($view === 'contacts') {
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
    }
    return $result;
}
