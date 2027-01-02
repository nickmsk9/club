<?php
// Защита от прямого доступа
if (!defined("IN_TRACKER")) {
    die("Hacking attempt!");
}

// === ПОДКЛЮЧЕНИЕ ОСНОВНЫХ ФАЙЛОВ ===
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/init.php';
require_once __DIR__ . '/user_classes.php';
require_once __DIR__ . '/global.php';
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/blocks.php';
require_once __DIR__ . '/secrets.php';

// === КЛАССЫ ===
require_once __DIR__ . '/class/class.cache.php';
require_once __DIR__ . '/class/class.bbcode.php';
require_once __DIR__ . '/class/class.bookmarks.php';
require_once __DIR__ . '/class/class.torrenttable.php';
require_once __DIR__ . '/class/class.timeago.php';
require_once __DIR__ . '/class/class.subscribetable.php';
require_once __DIR__ . '/class/class.commentable.php';
require_once __DIR__ . '/class/class.commentable_ajax.php';
require_once __DIR__ . '/class/class.redis_cache.php';

// Инициализация кеша
$redisCache = new RedisCache();

// === КОНСТАНТЫ СИСТЕМЫ ===
define("BETA", 0); // Режим beta
define("BETA_NOTICE", "<br />Внимание: Данный билд — Release Candidate 0! Возможны ошибки.");
define("DEBUG_MODE", 0); // Показывать SQL-запросы внизу страницы
define("VERSION", "<a href=\"/\" target=\"_blank\" style=\"cursor: help;\" title=\"WNE BTTS Beta 2009\" class=\"copyright\">WNE BTTS</a> v 1.830 | <a class=\"copyright\" href=\"{$DEFAULTBASEURL}/sitemap.php\" title='Карта сайта'>Карта сайта</a>");
define("TBVERSION", "<noindex><a href=\"http://www.tbdev.net\" target=\"_blank\" style=\"cursor: help;\" title=\"Общедоступная OpenSource база использованная для этого движка\" class=\"copyright\">TBDev</a></noindex> v2.0 | " . VERSION);

function sanitize_input(array &$data): void {
    foreach ($data as &$value) {
        if (is_array($value)) {
            sanitize_input($value);
        } else {
            $value = trim($value);
        }
    }
}

sanitize_input($_GET);
sanitize_input($_POST);
sanitize_input($_COOKIE);
