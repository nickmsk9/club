<?php

require_once("include/bittorrent.php");
require_once("include/functions_global.php");
require_once("include/class/class.redis_chat.php");
// Подключение к БД и gzip
gzip();
dbconn();

// Проверка авторизации
if (!isset($CURUSER)) {
    die('Доступ запрещён.');
}

if ($CURUSER['enabled'] === 'no') {
    die('Ваш аккаунт отключён.');
}

function chat_unavailable(): void
{
    http_response_code(503);
    exit('Чат временно недоступен.');
}

$redis = $redisCache->connection();
if (!$redis) {
    chat_unavailable();
}
$chat = new RedisChat($redis);

header("Content-Type: text/html; charset=utf-8");

$action = $_REQUEST['action'] ?? '';

if ($action === 'add') {
    $rawText = $_POST['text'] ?? '';
    if (!is_string($rawText)) {
        http_response_code(400);
        exit;
    }
    $decodedText = trim($rawText);
    if (!mb_check_encoding($decodedText, 'UTF-8')) {
        $decodedText = mb_convert_encoding($decodedText, 'UTF-8', 'Windows-1251, ISO-8859-1');
    }
    // Удаляем управляющие символы
    $decodedText = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $decodedText);

    $decodedText = mb_substr($decodedText, 0, 500, 'UTF-8');
    if ($decodedText === '') {
        exit;
    }

    // Убираем [img] теги для слабых классов
    if (get_user_class() < UC_SPOWER) {
        $bb = ["#\\[img\\]([^?](?:[^\\[]+|\\[(?!url)).(gif|jpg|jpeg|png))\\[/img\\]#i"];
        $html = ["*[url=\\1]картинка[/url]*"];
        $decodedText = preg_replace($bb, $html, $decodedText);
    }

    // Форматируем текст (например, bbcode, html)
    $formattedMessage = format_comment($decodedText);

    // Собираем данные пользователя и сообщение
    $userData = [
        'user' => $CURUSER['id'],
        'username' => $CURUSER['username'],
        'class' => $CURUSER['class'],
        'warned' => $CURUSER['warned'],
        'donor' => $CURUSER['donor'],
        'gender' => $CURUSER['gender'],
        'parked' => $CURUSER['parked'],
        'enabled' => $CURUSER['enabled'],
        'time' => time(),
        'message' => $formattedMessage
    ];

    // Добавление в базу
    $mysqli->execute_query(
        'INSERT INTO shoutbox (userid, username, class, warned, donor, gender, parked, enabled, date, text)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
        array_values($userData)
    );
    $userData['id'] = $mysqli->insert_id;
    try {
        $chat->add($userData);
    } catch (RedisException $e) {
        chat_unavailable();
    }
}

if ($action === 'delete') {
    if (get_user_class() >= UC_MODERATOR) {
        $id = (int)($_POST['id'] ?? 0);
        $tid = (int)($_POST['tid'] ?? 0);
        try {
            $removed = $chat->delete($id, $tid);
        } catch (RedisException $e) {
            chat_unavailable();
        }
        if ($removed) {
            sql_query("DELETE FROM shoutbox WHERE id = $id AND date = $tid") or sqlerr(__FILE__, __LINE__);

        }
    } else {
        die("Нет прав на удаление сообщений.");
    }
}

// Проверка блокировки чата
if ($CURUSER['chat_ban'] === 'yes') {
    if ($CURUSER['chat_ban_until'] === '0000-00-00 00:00:00') {
        die("<div style='text-align:center'><b>Вы навсегда забанены в чате.</b></div>");
    } else {
        $timeLeft = mkprettytime(strtotime($CURUSER['chat_ban_until']) - gmtime());
        die("<div style='text-align:center'><b>Вы забанены в чате. До разблокировки: $timeLeft</b></div>");
    }
}

// Разметка зависит от прав, часового пояса и имени текущего пользователя.
try {
    $msg = $chat->messages();
} catch (RedisException $e) {
    chat_unavailable();
}

// Генерация HTML-вывода
$html = "<table border='0' width='100%' id='chatbox' style='word-wrap: break-word;'>\n";
$rowNum = 0;
$canDelete = get_user_class() >= UC_MODERATOR;

foreach ($msg as $arr) {
    $del = '';
    if ($canDelete) {
        $del = " <span class='delmess' id='{$arr['id']}' tid='{$arr['time']}' style='cursor:pointer;'><img src='pic/delc.png' title='Удалить сообщение' /></span>\n";
    }

    $profile = '';
    if ($arr['gender'] == 1) {
        $profile = "<a href='user/id{$arr['user']}'><img src='pic/chatm.png' border='0' title='Профиль' /></a> ";
    } elseif ($arr['gender'] == 2) {
        $profile = "<a href='user/id{$arr['user']}'><img src='pic/chatf.png' border='0' title='Профиль' /></a> ";
    }

    $priv = "<span onclick=\"javascript:parent.jqcc.cometchat.chatWith('{$arr['user']}');\" style='cursor:pointer;'><img src='pic/privc.png' border='0' title='Приват' /></span>";

    $name = "<a style='cursor:pointer;' onclick=\"parent.document.shbox.text.focus();parent.document.shbox.text.value='[b]{$arr['username']}[/b]: '+parent.document.shbox.text.value;return false;\">" . get_user_class_color($arr['class'], $arr['username']) . get_user_icons_chat($arr) . "</a>";
    $datum = gmdate("H:i:s", $arr['time'] + ($CURUSER['timezone'] + $CURUSER['dst']) * 60);
    $message = $arr['message'];

    if ($arr['user'] === $CURUSER['id']) {
        $bg = ($rowNum % 2 === 0) ? '#FDFDFD' : '#F4F0E8';
        $html .= "<tr style=\"background-color:{$bg}\"><td><span class='date'>[$datum]</span> $del $profile $priv <u><b>$name</b></u>: <font color='#3D3A3A'>$message</font></td></tr>\n";
        $rowNum++;
    } else {
        if (strpos($message, "<strong>{$CURUSER['username']}</strong>") !== false) {
            $message = str_replace($CURUSER['username'], "<u><strong>{$CURUSER['username']}</strong></u>", $message);
        }
        $bg = ($rowNum % 2 === 0) ? '#FDFDFD' : '#F4F0E8';
        $html .= "<tr style=\"background-color:{$bg}\"><td><span class='date'>[$datum]</span> $del $profile $priv $name: $message</td></tr>\n";
        $rowNum++;
    }
}

$html .= "</table>";
echo $html;
