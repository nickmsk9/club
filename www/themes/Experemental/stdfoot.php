<?php
if (!defined('UC_SYSOP')) {
    exit;
}
getlang('stdfoot');
// ВКонтакте остаётся в подвале ссылкой, без загрузки стороннего виджета.
global $orbital_blocks;
$originalBlocks = $orbital_blocks;
$orbital_blocks = array_filter($orbital_blocks, static fn($block) => $block['blockfile'] !== 'block-vkontakte.php');
show_blocks('d');
$orbital_blocks = $originalBlocks;
?>

</main>
<footer class="wrap colophon">
  <nav aria-label="О клубе">
    <a href="/rules.php">Правила</a>
    <a href="/support.php">Поддержка</a>
    <a href="/forum/view/topic/id1578&amp;page=1">Как пользоваться</a>
    <a href="/forum/view/topic/id1492&amp;page=1">Помочь клубу</a>
    <a href="/copyrights.php"><?= $lang['copirajteram'] ?></a>
  </nav>
  <nav aria-label="Сообщество">
    <a href="/photo.php">Фотоальбом</a>
    <a href="/radio/index.html" target="_blank" rel="noopener">Радио</a>
    <a href="http://xrupic.ru/" target="_blank" rel="noopener">Фотохостинг</a>
    <a href="https://vk.com/animeclublv">ВКонтакте</a>
    <a href="https://twitter.com/animeclublv">Twitter</a>
  </nav>
  <small><?= TBVERSION ?> · <?= $lang['desinged'] ?> <a href="http://strayd.free-lance.ru">strayd</a> <?= $lang['desinged2'] ?> <a href="http://www.wsmyn.com/">WSMYN</a></small>
  <?php if (get_user_class() == UC_SYSOP):
      $seconds = max(0.000001, timer() - $tstart);
      $sqlPercent = 100 * $querytime / $seconds;
  ?>
    <details class="debug">
      <summary>Диагностика · <?= round($seconds * 1000) ?> мс · <?= (int)$queries ?> SQL</summary>
      <?= sprintf($lang['page_generated'], round($seconds, 4), $queries, round(100 - $sqlPercent, 2), round($sqlPercent, 2)) ?>
      · Чтений кеша <?= $mcache->getCacheReadTimes() ?> · Записей <?= $mcache->getCacheWriteTimes() ?>
      · <?= mksize(memory_get_usage()) ?> · PHP <?= PHP_VERSION ?>
      <?php if (DEBUG_MODE):
          foreach ($query_stat ?? [] as $query): ?>
              <pre><?= round($query['seconds'] * 1000, 2) ?> мс <?= htmlspecialchars($query['query']) ?></pre>
          <?php endforeach;
          foreach (['read', 'write'] as $type):
              foreach ($mcache->getKeyHits($type) as $key => $hits): ?>
                  <div><?= $type ?> <?= htmlspecialchars($key) ?> × <?= $hits ?></div>
              <?php endforeach;
          endforeach;
      endif ?>
    </details>
  <?php endif ?>
</footer>
<?php require ROOT_PATH . 'include/torrentchat_bar.php'; ?>
</body>
</html>
