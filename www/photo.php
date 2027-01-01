<?php
require_once 'include/bittorrent.php';
dbconn();
loggedinorreturn();

$photos = [];
$result = sql_query("SELECT id, username, class, photo FROM users WHERE photo NOT IN ('', '0') ORDER BY id")
    or sqlerr(__FILE__, __LINE__);
while ($row = $result->fetch_assoc()) {
    $file = $row['photo'];
    if ($file === basename($file) && is_file(__DIR__ . '/photo/' . $file)) {
        $photos[] = $row;
    }
}

stdhead('Фотографии');
begin_main_frame();
begin_frame('Фотографии', true);

if (!$photos) {
    echo '<p>Фотографий пока нет. Добавить свою фотографию можно в <a href="/my.php">настройках профиля</a>.</p>';
} else {
    $perPage = 16;
    $page = min(max(0, (int)($_GET['page'] ?? 0)), intdiv(count($photos) - 1, $perPage));
    [$pagerTop, $pagerBottom] = pager($perPage, count($photos), '/photo.php?', ['page' => $page]);
    ?>
    <link rel="stylesheet" href="/fancybox/fancybox.css">
    <script src="/fancybox/fancybox.js"></script>
    <script>
    jQuery(function ($) {
        if ($.fn.fancybox) $('.gallery a.screen').fancybox({overlayShow: false});
    });
    </script>
    <?= $pagerTop ?>
    <div class="gallery" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,180px),1fr));gap:16px">
        <?php foreach (array_slice($photos, $page * $perPage, $perPage) as $row):
            $id = (int)$row['id'];
            $name = htmlspecialchars($row['username']);
            $photo = '/photo/' . rawurlencode($row['photo']);
            ?>
            <div style="text-align:center">
                <a class="screen" href="<?= $photo ?>" rel="profile-photos">
                    <img src="<?= $photo ?>" alt="Фото пользователя <?= $name ?>" loading="lazy"
                         style="width:100%;max-width:200px;height:160px;object-fit:contain">
                </a><br>
                <a href="/user/id<?= $id ?>"><?= get_user_class_color($row['class'], $name) ?></a>
                <?php if (get_user_class() >= UC_MODERATOR): ?>
                    · <a href="/foto.php?act=deladmin&amp;id=<?= $id ?>" onclick="return confirm('Удалить фотографию?')">Удалить</a>
                <?php endif ?>
            </div>
        <?php endforeach ?>
    </div>
    <?= $pagerBottom ?>
    <?php
}

end_frame();
end_main_frame();
stdfoot();
