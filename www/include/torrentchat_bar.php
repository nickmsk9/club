<?php
if (!defined('IN_TRACKER')) {
    exit;
}
global $CURUSER;
?>
<link rel="stylesheet" href="/torrentchat/bar.css?v=<?= filemtime(ROOT_PATH . 'torrentchat/bar.css') ?>">
<div id="tc-space"></div>
<nav id="cometchat_base" aria-label="TorrentChat" data-account="<?= (int)($CURUSER['id'] ?? 0) ?>">
  <?php if (empty($CURUSER['id'])): ?>
    <a href="/login.php?returnto=%2Fchat.php">TorrentChat · Войти в чат</a>
  <?php else: ?>
    <button type="button" data-view="room"><span class="tc-dot"></span> Общий чат</button>
    <button type="button" data-view="news">Объявления</button>
  <?php endif ?>
    <button type="button" id="club-radio-play" aria-label="Включить радио" aria-pressed="false" disabled>▶ Радио</button>
    <input type="range" id="club-radio-volume" min="0" max="100" aria-label="Громкость радио" title="Громкость радио">
    <audio id="club-radio-audio" preload="none"></audio>
    <span id="club-radio-status" role="status" class="radio-status"></span>
  <?php if (!empty($CURUSER['id'])): ?>
    <button id="tc-gear" type="button" popovertarget="tc-settings" title="Оформление чата" aria-label="Оформление чата">⚙</button>
    <div id="tc-settings" popover>
      <label for="tc-theme">Тема чата</label>
      <select id="tc-theme" disabled>
        <option value="classic">Светлая</option>
        <option value="night">Ночная</option>
        <option value="forest">Лесная</option>
      </select>
      <small id="tc-theme-status" role="status"></small>
    </div>
    <button type="button" data-view="contacts">Диалоги <strong id="tc-count" hidden></strong></button>
    <section id="tc-panel" hidden aria-label="Окно чата">
      <div class="tc-head">
        <button type="button" id="tc-back" aria-label="К диалогам" hidden>‹</button>
        <strong id="tc-title"></strong>
        <button type="button" id="tc-close" aria-label="Свернуть чат">−</button>
      </div>
      <div id="tc-list" role="log" aria-live="polite"></div>
      <div id="tc-error" role="status" hidden></div>
      <form id="tc-form" hidden>
        <input aria-label="Сообщение" maxlength="1000" autocomplete="off" placeholder="Напишите сообщение…" required>
        <button type="submit" aria-label="Отправить">➤</button>
      </form>
    </section>
  <?php endif ?>
</nav>
<script src="/radio/player.js?v=<?= filemtime(ROOT_PATH . 'radio/player.js') ?>" defer></script>
<?php if (!empty($CURUSER['id'])): ?>
<script src="/torrentchat/bar.js?v=<?= filemtime(ROOT_PATH . 'torrentchat/bar.js') ?>" defer></script>
<?php endif ?>
