<?php
declare(strict_types=1);

function trackerCleanup(mysqli $db, int $cutoff): void
{
    // Match announce's lock order. Never overwrite live counts from an earlier snapshot.
    $ids = $db->query("SELECT DISTINCT torrent FROM peers WHERE last_action < $cutoff");
    foreach ($ids as $row) {
        $id = (int)$row['torrent'];
        $db->begin_transaction();
        try {
            $db->query("SELECT id FROM torrents WHERE id=$id FOR UPDATE");
            $db->query("DELETE FROM peers WHERE torrent=$id AND last_action<$cutoff");
            $db->query("UPDATE snatched s SET seeder='no',connectable='no' WHERE torrent=$id AND seeder='yes'
                AND NOT EXISTS (SELECT 1 FROM peers p WHERE p.torrent=$id AND p.userid=s.userid AND p.seeder='yes')");
            $db->query("UPDATE torrents SET
                seeders=(SELECT COUNT(*) FROM peers WHERE torrent=$id AND seeder='yes'),
                leechers=(SELECT COUNT(*) FROM peers WHERE torrent=$id AND seeder='no') WHERE id=$id");
            $db->commit();
        } catch (Throwable $e) {
            $db->rollback();
            throw $e;
        }
    }
}
