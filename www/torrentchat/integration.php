<?php

/////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////

/* НАСТРОЙКИ */


// Не уничтожать сессию при выходе
define('DO_NOT_DESTROY_SESSION', '0');

// Разрешить переключение пользователей
define('SWITCH_ENABLED', '1');

// Подключать jQuery
define('INCLUDE_JQUERY', '0');



// Добавлять активность пользователей
define('ADD_LAST_ACTIVITY', '1');

/////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////

/* НАСТРОЙКИ БАЗЫ ДАННЫХ */

// Подключаем основные файлы трекера
include_once dirname(dirname(__FILE__)) . "/include/bittorrent.php";


// Подключение к БД и загрузка языка
dbconn();
getlang();


define('DB_USERTABLE', 'cometchat_status');
define('TABLE_PREFIX', '');
define('DB_USERTABLE_USERID', 'userid');
define('DB_USERTABLE_NAME', 'username');
define('DB_USERTABLE_USERAVATAR', 'avatar');
define('DB_USERTABLE_USERGENDER', 'gender');
define('DB_USERTABLE_LASTACTIVITY', 'last_access');

/////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////

/* ФУНКЦИИ */

// Получить ID текущего пользователя
function getUserID() {
    global $CURUSER;
    $userid = 0;
    if ($CURUSER) {
        $userid = $CURUSER['id'];
    }
    return $userid;
}

function getFriendsList($userid, $time): string
{
    $user = (int) $userid;
    return "SELECT u.id AS userid, u.username, COALESCE(s.last_access, 0) AS lastactivity,
                   u.avatar, s.message, u.gender, s.status
            FROM friends f JOIN users u ON u.id = f.friendid
            LEFT JOIN cometchat_status s ON s.userid = u.id
            WHERE f.userid = $user AND f.status = 'yes' ORDER BY u.username";
}

function getUserDetails($userid): string
{
    $user = (int) $userid;
    return "SELECT u.id AS userid, u.username, u.avatar, u.gender, COALESCE(s.last_access, 0) AS lastactivity,
                   s.message, s.status FROM users u LEFT JOIN cometchat_status s ON s.userid = u.id
            WHERE u.id = $user";
}

function getUserStatus($userid): string
{
    return 'SELECT message, status FROM cometchat_status WHERE userid = ' . (int) $userid;
}

function updateLastActivity($userid): string
{
    $user = (int) $userid;
    return "INSERT INTO cometchat_status (userid, username, avatar, gender, last_access)
            SELECT id, username, avatar, gender, UNIX_TIMESTAMP() FROM users WHERE id = $user
            ON DUPLICATE KEY UPDATE last_access = UNIX_TIMESTAMP()";
}

// Получить ссылку на профиль
function getLink($link) {
    return "./user/id" . $link;
}

// Получить аватар пользователя
function getAvatar($image) {
    if ($image == "") {
        return 'http://' . $_SERVER['HTTP_HOST'] . '/themes/Anime/images/default_avatar.gif';
    } else {
        return 'http://' . $_SERVER['HTTP_HOST'] . '/timthumb.php?src=' . $image . '&w=20&zc=1&q=100';
    }
}

// Получить иконку пола
function getGender($img_gender) {
    if ($img_gender == 1) return "./pic/ico_m.png";
    if ($img_gender == 2) return "./pic/ico_w.png";
    return "./pic/no_icon.png";
}

// Получить временную метку
function getTimeStamp() {
    return time();
}
