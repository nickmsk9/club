<?php
if (!defined('UC_SYSOP')) {
    exit;
}
global $lang, $CURUSER, $BASEURL;
getlang('stdhead');
// В основном русском словаре ключ июля записан как jule.
$lang['my_months_july'] ??= $lang['my_months_jule'] ?? 'Июль';
gzip(true);
$page = basename($_SERVER['SCRIPT_FILENAME'] ?? $_SERVER['SCRIPT_NAME'], '.php');
$home = in_array($page, ['index', 'index2'], true);
$nav = [
    'index' => ['/', 'Главная'],
    'browse' => ['/browse', 'Каталог'],
    'forum' => ['/forum', 'Форум'],
    'blogs' => ['/blogs.php', 'Блоги'],
    'topten' => ['/topten.php', 'Топ-10'],
];
$themeUrl = '/themes/Experemental/';
?>
<!doctype html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= $title ?> :: <?= $lang['title'] ?></title>
<base href="<?= htmlspecialchars($BASEURL, ENT_QUOTES) ?>/">
<link rel="icon" href="/favicon.ico">
<meta name="description" content="Аниме-клуб — каталог релизов, форум и блоги. <?= $title ?>">
<meta name="yandex-verification" content="4705fdc3e8a69b90">
<meta name="verify-v1" content="ZqhkwDhbgj0d/Hcy3/pilgh5tnAK2IwiTr2CbIGA1HY=">
<meta name="verify-reformal" content="11b7f61a5eba9553137a4780">
<?php loadCSS('css/', 'features.css', 'all', 'v=1'); ?>
<link rel="stylesheet" href="<?= $themeUrl ?>Anime.css?v=<?= filemtime(__DIR__ . '/Anime.css') ?>">
<?php if ($home || in_array($page, ['details', 'userdetails', 'browse'], true)): ?>
<link rel="stylesheet" href="<?= $themeUrl ?>pages.css?v=<?= filemtime(__DIR__ . '/pages.css') ?>">
<script defer src="<?= $themeUrl ?>pages.js?v=<?= filemtime(__DIR__ . '/pages.js') ?>"></script>
<?php endif ?>
<?php loadJS('js/', ['jquery.js', 'features.js', 'blocks.js?v=' . filemtime(ROOT_PATH . 'js/blocks.js'), 'resizer.js']); ?>
<script>jQuery.noConflict();</script>
<script defer src="<?= $themeUrl ?>club.js?v=<?= filemtime(__DIR__ . '/club.js') ?>"></script>
</head>
<body data-page="<?= htmlspecialchars($page, ENT_QUOTES) ?>" class="club <?= $home ? 'home' : '' ?>">
<a class="skip" href="#main">К содержанию</a>
<header class="mast">
  <div class="wrap barline">
    <a class="brand" href="/" aria-label="AnimeClub, главная">
      <svg viewBox="0 0 42 38" width="40" height="38" aria-hidden="true">
        <path fill="currentColor" d="M2 23 5 2l12 8q5-1 9 0L38 2l2 21c1 17-39 17-38 0Z"/>
        <path fill="#fff" d="m8 18 10 3c-2 6-10 4-10-3m26 0-10 3c2 6 10 4 10-3"/>
        <path d="m18 27 3 2 3-2" stroke="#fff" stroke-width="2" fill="none"/>
      </svg>AnimeClub
    </a>
    <nav aria-label="Основное меню">
      <?php foreach ($nav as $key => [$url, $label]): ?>
        <a href="<?= $url ?>"<?= $page === $key || ($home && $key === 'index') || ($page === 'details' && $key === 'browse') ? ' aria-current="page"' : '' ?>><?= $label ?></a>
      <?php endforeach ?>
    </nav>
    <form class="lookup" action="/browse" role="search">
      <input type="search" name="search" aria-label="Поиск по каталогу" placeholder="Найти аниме" required>
      <button aria-label="Найти"><?php club_icon('search'); ?></button>
    </form>
    <?php if ($CURUSER):
        $username = htmlspecialchars($CURUSER['username'], ENT_QUOTES);
        $ratio = $CURUSER['downloaded'] > 0
            ? number_format($CURUSER['uploaded'] / $CURUSER['downloaded'], 3)
            : ($CURUSER['uploaded'] ? '∞' : '—');
    ?>
      <a class="inbox" href="/message.php" aria-label="Сообщения, непрочитанных <?= (int)$unread ?>"><?php club_icon('mail'); ?>
        <?php if (!empty($unread)): ?><b><?= (int)$unread ?></b><?php endif ?>
      </a>
      <details class="account">
        <summary aria-label="Меню профиля">
          <?php if (!empty($CURUSER['avatar'])): ?>
            <img src="<?= htmlspecialchars($CURUSER['avatar'], ENT_QUOTES) ?>" alt="" width="34" height="34">
          <?php else: ?>
            <span class="initial"><?= htmlspecialchars(preg_replace('/\A(.).*\z/us', '$1', $CURUSER['username'])) ?></span>
          <?php endif ?>
          <span class="handle"><?= $username ?></span><?php club_icon('down'); ?>
        </summary>
        <div class="account-menu">
          <a class="profile-link" href="/user/id<?= (int)$CURUSER['id'] ?>"><?= $username ?></a>
          <dl>
            <dt>Рейтинг</dt><dd><?= $ratio ?></dd>
            <dt>Раздано</dt><dd><?= mksize($CURUSER['uploaded']) ?></dd>
            <dt>Скачано</dt><dd><?= mksize($CURUSER['downloaded']) ?></dd>
            <dt>Репутация</dt><dd><?= (int)$CURUSER['karma'] ?></dd>
          </dl>
          <a href="/my.php">Настройки профиля</a>
          <a href="/bookmarks.php">Закладки</a>
          <a href="/sub.php">Подписки</a>
          <a href="/mybonus.php">Бонусы <b><?= (float)$CURUSER['bonus'] ?></b></a>
          <a href="/vip_shop.php">VIP-магазин <b><?= (float)$CURUSER['bal'] ?> ₽</b></a>
          <?php if (classAllows('upload') && $CURUSER['upload'] === 'yes'): ?><a href="/upload.php">Загрузить релиз</a><?php endif ?>
          <?php if (classAllows('admin')): ?><a href="/admincp.php">Админка</a><?php endif ?>
          <?php if (classAllows('create')): ?><a href="/adduser.php">Добавить пользователя</a><?php endif ?>
          <?php if (classAllows('mass')): ?><a href="/staffmess.php">Массовое ЛС</a><?php endif ?>
          <a href="/logout.php">Выйти</a>
        </div>
      </details>
    <?php else: ?>
      <details class="account">
        <summary>Войти <?php club_icon('down'); ?></summary>
        <form class="account-menu" method="post" action="/takelogin.php">
          <label>Имя пользователя<input name="username" autocomplete="username" required></label>
          <label>Пароль<input type="password" name="password" autocomplete="current-password" required></label>
          <button>Войти</button><a href="/signup.php">Регистрация</a><a href="/recover.php">Забыли пароль?</a>
        </form>
      </details>
    <?php endif ?>
  </div>
</header>
<?php if ($home): ?><div class="coast" aria-hidden="true"></div><?php endif ?>
<main class="wrap" id="main">
<?php if (!empty($unread)): ?>
  <a class="notice" href="/message.php">Непрочитанные сообщения · <?= (int)$unread ?></a>
<?php endif ?>
<?php if (isset($CURUSER['override_class']) && $CURUSER['override_class'] != 255): ?>
  <a class="notice" href="/restoreclass.php"><?= $lang['lower_class'] ?></a>
<?php endif ?>
<?php if (($CURUSER['leechwarn'] ?? '') === 'yes'): ?>
  <p class="notice">Низкий рейтинг. Оставайтесь на раздаче, чтобы избежать отключения аккаунта до <?= htmlspecialchars($CURUSER['leechwarnuntil'] ?? '') ?>. <a href="/forum.php?action=viewtopic&amp;topicid=1799&amp;page=last">Подробнее</a></p>
<?php endif ?>
<?php
// Общий блок чата подключает отсутствующий css/chat.css. Стили уже в Anime.css.
if ($home) {
    ob_start();
    show_blocks('c');
    echo preg_replace('~<link rel="stylesheet" href="css/chat\.css[^"]*"[^>]*>~', '', ob_get_clean());
} else {
    show_blocks('c');
}
?>
