<?php
declare(strict_types=1);

if (!defined('IN_TRACKER')) {
    exit;
}

require_once __DIR__ . '/tracker_cleanup.php';

function docleanup(): void
{
    global $dooptimizedb;

    $db = database();
    trackerCleanup($db, (int) deadtime());
    $db->query('UPDATE torrents t LEFT JOIN (
        SELECT torrent, COUNT(*) AS total FROM comments GROUP BY torrent
    ) c ON c.torrent = t.id SET t.comments = COALESCE(c.total, 0)
    WHERE t.comments <> COALESCE(c.total, 0)');

    $db->execute_query('DELETE FROM shoutbox WHERE date < ?', [time() - 5 * 86400]);
    // Permanent bans in the legacy schema have a zero timestamp.
    $db->query('DELETE FROM bans WHERE YEAR(until) > 0 AND until < NOW()');
    $db->query("UPDATE tags t SET t.howmuch = (SELECT COUNT(*) FROM torrents s
        WHERE s.tags LIKE CONCAT('%', t.name, '%') AND s.category = t.category)");
    $db->query('DELETE FROM tags WHERE howmuch = 0');
    forgetBlocks('tags');

    $db->query('UPDATE forums f LEFT JOIN (
        SELECT t.forumid, COUNT(DISTINCT t.id) AS topics, COUNT(p.topicid) AS posts
        FROM topics t LEFT JOIN posts p ON p.topicid = t.id GROUP BY t.forumid
    ) totals ON totals.forumid = f.id
    SET f.postcount = COALESCE(totals.posts, 0), f.topiccount = COALESCE(totals.topics, 0)');

    if (!empty($dooptimizedb)) {
        foreach ($db->query('SHOW TABLE STATUS') as $table) {
            $name = '`' . str_replace('`', '``', $table['Name']) . '`';
            if ($table['Engine'] === 'MyISAM') {
                $db->query("REPAIR TABLE $name");
            }
            if ($table['Engine'] !== null) {
                $db->query("OPTIMIZE TABLE $name");
            }
        }
    }

    write_log('Очистка системы завершена', 'green', 'system');
}
