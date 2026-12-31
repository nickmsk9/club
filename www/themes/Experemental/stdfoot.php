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
// Учёт гостей (для статистики)
if (!$CURUSER) {
    if (!isset($_SESSION['guest_access']) || $_SESSION['guest_access'] < time() - 300) {
        $_SESSION['guest_access'] = time();
        $ip = getip();
        $browser = md5($_SERVER['HTTP_USER_AGENT']);
        $guests = sql_query("SELECT ip FROM guests WHERE ip = '$ip'") or sqlerr(__FILE__, __LINE__);
        if (mysqli_num_rows($guests) == 0)
            sql_query("INSERT INTO guests (ip, time_accessed, browser, loc) VALUES ('$ip', " . sqlesc(time()) . "," . sqlesc($browser) . ", 'http://" . $_SERVER["HTTP_HOST"] . $_SERVER['REQUEST_URI'] . "')") or sqlerr(__FILE__, __LINE__);
    }

    if (cache_check("guests", 300)) {
        $res = cache_read("guests");
    } else {
        $dt = sqlesc(time() - 300);
        $res = sql_query("SELECT id, time_accessed FROM guests WHERE time_accessed < $dt") or sqlerr(__FILE__, __LINE__);
        $guests_cache = [];
        while ($cache_data = mysqli_fetch_array($res))
            $guests_cache[] = $cache_data;
        cache_write("guests", $guests_cache);
        $res = $guests_cache;
    }

    if ($res > 0) {
        foreach ($res as $arr) {
            sql_query("DELETE FROM guests WHERE id = $arr[id]") or sqlerr(__FILE__, __LINE__);
        }
    }
}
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
</body>
</html>
