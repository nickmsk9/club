<?php
defined('IN_TRACKER') or exit;

function subscriptionButton(int $torrentId, bool $subscribed): void
{
    $_SESSION['subscription_token'] ??= bin2hex(random_bytes(32));
    ?>
    <form method="post" action="/sub.php" style="display:inline">
        <input type="hidden" name="token" value="<?= $_SESSION['subscription_token'] ?>">
        <input type="hidden" name="torid" value="<?= $torrentId ?>">
        <button name="act" value="<?= $subscribed ? 'remove' : 'add' ?>"><?= $subscribed ? 'Отписаться' : 'Подписаться' ?></button>
    </form>
    <?php
}

function subscribetable(mysqli_result $rows, int $sort, string $direction): void
{
    $_SESSION['subscription_token'] ??= bin2hex(random_bytes(32));
    $moderator = get_user_class() >= UC_MODERATOR;
    $headers = [3 => 'Комментарии', 5 => 'Размер', 7 => 'Сиды', 8 => 'Пиры', 9 => 'Автор'];
    ?>
    <form method="post" action="/sub.php">
        <input type="hidden" name="token" value="<?= $_SESSION['subscription_token'] ?>">
        <input type="hidden" name="act" value="del">
        <div style="overflow-x:auto">
        <table width="100%" cellpadding="6">
            <thead><tr>
                <th>Раздача</th>
                <?php foreach ($headers as $key => $label):
                    $next = $sort === $key && $direction === 'desc' ? 'asc' : 'desc'; ?>
                    <th><a href="/sub.php?sort=<?= $key ?>&amp;type=<?= $next ?>"><?= $label ?><?= $sort === $key ? ($direction === 'asc' ? ' ↑' : ' ↓') : '' ?></a></th>
                <?php endforeach ?>
                <th>Выбрать</th>
            </tr></thead>
            <tbody>
            <?php while ($row = $rows->fetch_assoc()):
                $name = htmlspecialchars($row['name']);
                $category = (int)$row['category']; ?>
                <tr>
                    <td>
                        <?php if ($row['image1']): ?>
                            <img src="<?= htmlspecialchars($row['image1']) ?>" alt="" width="42" loading="lazy" decoding="async" style="float:left;margin-right:10px">
                        <?php endif ?>
                        <a href="/details/id<?= (int)$row['id'] ?>"><b><?= $name ?></b></a><br>
                        <small><a href="/browse/cat<?= $category ?>"><?= cat_name($category, true) ?></a>
                        <?php foreach (array_filter(array_map('trim', explode(',', $row['tags'] ?? ''))) as $tag): ?>
                            · <a href="/browse?tag=<?= rawurlencode($tag) ?>"><?= htmlspecialchars($tag) ?></a>
                        <?php endforeach ?>
                        </small>
                    </td>
                    <td><?= (int)$row['comments'] ?></td>
                    <td style="white-space:nowrap"><?= mksize($row['size']) ?></td>
                    <td><?= (int)$row['seeders'] ?></td>
                    <td><?= (int)$row['leechers'] ?><?= $moderator ? ' (' . (int)$row['times_completed'] . ')' : '' ?></td>
                    <td>
                        <?php if ($row['owner_name']): ?>
                            <a href="/user/id<?= (int)$row['owner'] ?>"><?= get_user_class_color($row['owner_class'], htmlspecialchars($row['owner_name'])) ?></a>
                        <?php else: ?>—<?php endif ?>
                    </td>
                    <td><input type="checkbox" name="delsub[]" value="<?= (int)$row['subscribeid'] ?>" aria-label="<?= $name ?>"></td>
                </tr>
            <?php endwhile ?>
            </tbody>
        </table>
        </div>
        <p style="text-align:right"><button type="submit">Отписаться от выбранных</button></p>
    </form>
    <?php
}
