<?php
require "include/bittorrent.php";
global $mcache, $CURUSER, $lang;

dbconn(false);
loggedinorreturn();

function puke($text = "Вы забыли что-то?") {
    global $lang;
    stderr($lang['error'], $text);
}

function barf($text = "Пользователь удален") {
    global $lang;
    stderr($lang['success'], $text);
}



$action = $_POST['action'] ?? '';

if ($action === "edituser") {
    $userid = (int)($_POST["userid"] ?? 0);
    if (!is_valid_id($userid)) puke("Неверный ID пользователя");

    $res = sql_query("SELECT * FROM users WHERE id = $userid") or sqlerr(__FILE__, __LINE__);
    $arr = mysqli_fetch_assoc($res);
    if (!$arr) puke("Пользователь не найден");

    $updateset = [];
    $modcomment = $arr['modcomment'] ?? '';

    $curclass = (int)$arr["class"];
    if (!canModerateUser($curclass) || !isset($_SESSION['moderation_token'])
        || !is_string($_POST['token'] ?? null) || !hash_equals($_SESSION['moderation_token'], $_POST['token'])) {
        puke($lang['access_denied']);
    }
    if (!empty($_POST['deluser'])) {
        if (!classAllows('remove')) puke($lang['access_denied']);
        $mcache->delete_value('users_' . $userid);
        $username = $arr["username"];
        sql_query("DELETE FROM users WHERE id = $userid AND class=$curclass") or sqlerr(__FILE__, __LINE__);
        if ($mysqli->affected_rows !== 1) puke("Пользователь или его класс изменились.");
        sql_query("DELETE FROM messages WHERE receiver = $userid") or sqlerr(__FILE__, __LINE__);
        sql_query("DELETE FROM friends WHERE userid = $userid OR friendid = $userid") or sqlerr(__FILE__, __LINE__);
        sql_query("DELETE FROM blocks WHERE userid = $userid OR blockid = $userid") or sqlerr(__FILE__, __LINE__);
        sql_query("DELETE FROM peers WHERE userid = $userid") or sqlerr(__FILE__, __LINE__);

        write_log("Пользователь $username был удален пользователем {$CURUSER['username']}");
        barf("Пользователь $username удален");
    }

    $class = filter_var($_POST['class'] ?? $curclass, FILTER_VALIDATE_INT);
    if ($class !== $curclass && (!classAllows('users') || $class === false || !canAssignClass($class))) {
        puke("Недостаточно прав для изменения класса пользователя");
    }
    $weeks = (int)($_POST['warnlength'] ?? 0);
    $clear = ($_POST['warned'] ?? '') === 'no' && $arr['warned'] === 'yes';
    if ($weeks || $clear) {
        if (!classAllows('warn') || !in_array($weeks, [0, 1, 2, 4, 8, 255], true)) {
            puke($lang['access_denied']);
        }
        if ($clear) {
            $updateset[] = "warned='no'";
            $updateset[] = "warneduntil=NOW()";
            $note = 'Предупреждение снято';
        } else {
            $updateset[] = "warned='yes'";
            $updateset[] = "lastwarned=NOW()";
            $updateset[] = $weeks === 255 ? "warneduntil='9999-12-31 23:59:59'" : "warneduntil=DATE_ADD(NOW(), INTERVAL $weeks WEEK)";
            $note = 'Предупреждение. ' . trim($_POST['warnpm'] ?? '');
        }
        $modcomment = date('Y-m-d') . " — {$CURUSER['username']}. $note\n" . $modcomment;
        $updateset['history'] = 'modcomment=' . sqlesc($modcomment);
    }
    if (!classAllows('users')) {
        if ($updateset) {
            sql_query("UPDATE users SET " . implode(', ', $updateset) . " WHERE id=$userid AND class=$curclass") or sqlerr(__FILE__, __LINE__);
            $mcache->delete_value('users_' . $userid);
        }
        header("Location: /user/id$userid");
        exit;
    }

    $title = trim($_POST["title"] ?? '');
    $avatar = trim($_POST["avatar"] ?? '');
    $donate = trim($_POST["donate"] ?? '');
    $bonus = (int)($_POST["bonus"] ?? 0);
    // Гарантируем, что бонус в допустимом диапазоне для INT
    $bonus = max(0, min($bonus, 2147483647));
    $last_upload = trim($_POST["last_upload"] ?? '');
    $enabled = $_POST["enabled"] ?? 'yes';
    $chat_ban = $_POST["chat_ban"] ?? 'no';
    $chat_ban_length = (int)($_POST["chat_ban_length"] ?? 0);
    // Гарантируем неотрицательное значение chat_ban_length
    $chat_ban_length = max(0, $chat_ban_length);
    $chat_ban_pm = trim($_POST["chat_ban_pm"] ?? '');
    $donor = $_POST["donor"] ?? 'no';
    $upload = $_POST["upload"] ?? 'yes';
    $karma = isset($_POST["karma"]) && $CURUSER["id"] == 22 ? (int)$_POST["karma"] : $arr["karma"];
    // Гарантируем, что karma не превышает диапазон INT
    $karma = max(-2147483648, min($karma, 2147483647));
    $uploadtoadd = (float)($_POST["amountup"] ?? 0);
    $downloadtoadd = (float)($_POST["amountdown"] ?? 0);
    $formatup = $_POST["formatup"] ?? 'gb';
    $formatdown = $_POST["formatdown"] ?? 'gb';
    $mpup = $_POST["upchange"] ?? 'plus';
    $mpdown = $_POST["downchange"] ?? 'plus';
    $modcomm = trim($_POST["modcomm"] ?? '');
    $info = trim($_POST["info"] ?? '');


    $updateset[] = "enabled = " . sqlesc($enabled);
    $updateset[] = "donor = " . sqlesc($donor);
    $updateset[] = "avatar = " . sqlesc($avatar);
    $updateset[] = "karma = " . sqlesc($karma);
    if (!empty($donate) && $donate !== '0000-00-00 00:00:00' && preg_match('/^\d{4}-\d{2}-\d{2}( \d{2}:\d{2}:\d{2})?$/', $donate) && strtotime($donate) !== false) {
        $updateset[] = "vipuntil = " . sqlesc($donate);
    } else {
        $updateset[] = "vipuntil = " . sqlesc('1970-01-01 00:00:01');
    }
    $updateset[] = "bonus = " . sqlesc($bonus);
    if (!empty($last_upload) && $last_upload !== '0000-00-00 00:00:00' && preg_match('/^\d{4}-\d{2}-\d{2}( \d{2}:\d{2}:\d{2})?$/', $last_upload) && strtotime($last_upload) !== false) {
        $updateset[] = "last_upload = " . sqlesc($last_upload);
    } else {
        $updateset[] = "last_upload = " . sqlesc('1970-01-01 00:00:01');
    }
    $updateset[] = "title = " . sqlesc($title);
    if ($class !== $curclass) {
        $updateset[] = "class = $class";
        $updateset[] = "override_class = 255";
    }
    if (!empty($modcomm))
        $modcomment = date("Y-m-d") . " - Заметка от {$CURUSER['username']}: $modcomm\n" . $modcomment;
    $updateset['history'] = "modcomment = " . sqlesc($modcomment);
    $updateset[] = "info = " . sqlesc($info);

    if (!empty($_POST['resetkey'])) {
        $passkey = bin2hex(random_bytes(16));
        $updateset[] = "passkey = " . sqlesc($passkey);
    }

    $where = "id=$userid AND class=$curclass";
    if ($class !== $curclass && builtinClassName($class) === '') {
        $where .= " AND EXISTS (SELECT 1 FROM tracker_classes WHERE id=$class)";
    }
    sql_query("UPDATE users SET " . implode(", ", $updateset) . " WHERE $where") or sqlerr(__FILE__, __LINE__);
    if ($class !== $curclass && !$mysqli->affected_rows) puke("Класс изменился. Обновите страницу.");

    // Обработка изменения аплоада/даунлоада
    $mult = [
        'mb' => 1048576,
        'gb' => 1073741824
    ];

    // Раздача
    if ($uploadtoadd > 0) {
        $delta = $uploadtoadd * ($mult[$formatup] ?? 1073741824);
        if ($mpup === 'minus') $delta = -$delta;
        sql_query("UPDATE users SET uploaded = uploaded + $delta WHERE id = $userid") or sqlerr(__FILE__, __LINE__);
    }

    // Скачка
    if ($downloadtoadd > 0) {
        $delta = $downloadtoadd * ($mult[$formatdown] ?? 1073741824);
        if ($mpdown === 'minus') $delta = -$delta;
        sql_query("UPDATE users SET downloaded = downloaded + $delta WHERE id = $userid") or sqlerr(__FILE__, __LINE__);
    }

    $mcache->delete_value('users_' . $userid);

    $returnto = htmlentities($_POST["returnto"] ?? '');
    header("Location: $DEFAULTBASEURL/$returnto");
    die;

} elseif ($action === "confirmuser" && classAllows("users") && get_user_class() >= UC_MODERATOR) {
    $userid = (int)($_POST["userid"] ?? 0);
    $confirm = $_POST["confirm"] ?? '';

    if (!is_valid_id($userid))
        stderr($lang['error'], $lang['invalid_id']);

    $updateset = [
        "status = " . sqlesc($confirm),
        "last_login = " . sqlesc(get_date_time()),
        "last_access = " . sqlesc(get_date_time()),
    ];

    sql_query("UPDATE users SET " . implode(", ", $updateset) . " WHERE id = $userid") or sqlerr(__FILE__, __LINE__);

    $returnto = htmlentities($_POST["returnto"] ?? '');
    header("Location: $DEFAULTBASEURL/$returnto");
    die;
}

puke();