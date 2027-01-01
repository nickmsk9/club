<?php
require_once 'include/bittorrent.php';
dbconn(false);
loggedinorreturn();

$userid = (int)$CURUSER['id'];
$visible = get_user_class() >= UC_MODERATOR ? '1' : "(t.modded='yes' OR t.owner=$userid)";
$action = $_POST['act'] ?? $_GET['act'] ?? '';
$torid = (int)($_POST['torid'] ?? $_GET['torid'] ?? 0);
$_SESSION['subscription_token'] ??= bin2hex(random_bytes(32));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!is_string($_POST['token'] ?? null) || !hash_equals($_SESSION['subscription_token'], $_POST['token'])) {
        stderr('Подписки', 'Обновите страницу и повторите действие.');
    }
    if ($action === 'del') {
        $selected = $_POST['delsub'] ?? [];
        if (!is_array($selected) || !$selected) {
            stderr('Подписки', 'Выберите подписки для удаления.');
        }
        foreach ($selected as $id) {
            if (!is_string($id) || !ctype_digit($id)) {
                stderr('Подписки', 'Некорректный номер подписки.');
            }
        }
        $ids = implode(',', array_map('intval', $selected));
        sql_query("DELETE FROM subscribe WHERE userid=$userid AND id IN ($ids)") or sqlerr(__FILE__, __LINE__);
        header('Location: /sub.php', true, 303);
        exit;
    }
    if ($action === 'add') {
        $torrent = sql_query("SELECT t.id FROM torrents t WHERE t.id=$torid AND $visible") or sqlerr(__FILE__, __LINE__);
        if (!$torrent->num_rows) {
            stderr('Подписки', 'Раздача недоступна.');
        }
        sql_query("INSERT INTO subscribe (userid,torid)
            SELECT $userid,t.id FROM torrents t
            LEFT JOIN subscribe s ON s.torid=t.id AND s.userid=$userid
            WHERE t.id=$torid AND $visible AND s.id IS NULL") or sqlerr(__FILE__, __LINE__);
    } elseif ($action === 'remove' && $torid > 0) {
        sql_query("DELETE FROM subscribe WHERE userid=$userid AND torid=$torid") or sqlerr(__FILE__, __LINE__);
    } else {
        stderr('Подписки', 'Неизвестное действие.');
    }
    header("Location: /details/id$torid", true, 303);
    exit;
}

stdhead('Подписки');
begin_main_frame();
begin_frame('Подписки');
if ($action === 'add' && $torid > 0) {
    // Старые ссылки из карточек открывают подтверждение.
    $torrent = sql_query("SELECT t.name FROM torrents t WHERE t.id=$torid AND $visible")->fetch_assoc();
    if ($torrent) {
        echo '<p>' . htmlspecialchars($torrent['name']) . '</p>';
        subscriptionButton($torid, false);
    } else {
        echo '<p>Раздача недоступна.</p>';
    }
} else {
    $from = "FROM subscribe s JOIN torrents t ON t.id=s.torid WHERE s.userid=$userid AND $visible";
    $count = (int)sql_query("SELECT COUNT(*) $from")->fetch_row()[0];
    if (!$count) {
        echo '<p>У вас пока нет подписок. Откройте <a href="/browse">каталог</a> и нажмите «Подписаться» на странице раздачи.</p>';
    } else {
        $columns = [3 => 'comments', 5 => 'size', 7 => 'seeders', 8 => 'leechers', 9 => 'owner_name'];
        $sort = (int)($_GET['sort'] ?? 0);
        $column = $columns[$sort] ?? 'added';
        $direction = ($_GET['type'] ?? '') === 'asc' ? 'asc' : 'desc';
        $page = min(max(0, (int)($_GET['page'] ?? 0)), intdiv($count - 1, 25));
        [$top, $bottom, $limit] = pager(25, $count, "/sub.php?sort=$sort&amp;type=$direction&amp;", ['page' => $page]);
        $rows = sql_query("SELECT s.id AS subscribeid, t.id, t.name, t.category, t.tags, t.image1,
            t.comments, t.size, t.seeders, t.leechers, t.times_completed, t.owner, t.owner_name, t.owner_class
            $from ORDER BY t.$column $direction, t.id DESC $limit") or sqlerr(__FILE__, __LINE__);
        echo $top;
        subscribetable($rows, $sort, $direction);
        echo $bottom;
    }
}
end_frame();
end_main_frame();
stdfoot();
