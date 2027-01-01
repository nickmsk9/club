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
    <a href="/chat.php" class="tc-brand" title="Открыть на отдельной странице">TorrentChat ↗</a>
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
<?php if (!empty($CURUSER['id'])): ?>
<script src="/torrentchat/bar.js?v=<?= filemtime(ROOT_PATH . 'torrentchat/bar.js') ?>" defer></script>
<?php endif ?>
