-- MySQL 8. Run once with writes paused, after backup. Legacy tables contain zero dates.
SET @old_tracker_mode = @@SESSION.sql_mode;
SET SESSION sql_mode = 'NO_ENGINE_SUBSTITUTION';
ALTER TABLE users ENGINE=InnoDB, MODIFY ip VARCHAR(45) NOT NULL,
    MODIFY passkey_ip VARCHAR(45) NOT NULL DEFAULT '', ADD INDEX tracker_key(passkey);
ALTER TABLE torrents ENGINE=InnoDB;
ALTER TABLE files ENGINE=InnoDB;
ALTER TABLE cheaters ENGINE=InnoDB, MODIFY userip VARCHAR(45) NOT NULL DEFAULT '0';
ALTER TABLE peers ENGINE=InnoDB, ROW_FORMAT=DYNAMIC, DROP INDEX ip, DROP INDEX torrent,
    MODIFY userid BIGINT UNSIGNED NOT NULL, MODIFY torrent INT UNSIGNED NOT NULL,
    ADD UNIQUE KEY session_key(torrent,userid,peer_id),
    ADD INDEX active(torrent,last_action,seeder), ADD INDEX expiry(last_action),
    ADD COLUMN seen4 INT UNSIGNED NOT NULL DEFAULT 0,
    ADD COLUMN seen6 INT UNSIGNED NOT NULL DEFAULT 0,
    ADD COLUMN port6 SMALLINT UNSIGNED NOT NULL DEFAULT 0;
-- Legacy ipv6 was supplied by clients, so wait for an actual connection.
UPDATE peers SET seen4=last_action, ipv6='', passkey='';
ALTER TABLE snatched ENGINE=InnoDB, MODIFY userid BIGINT UNSIGNED NOT NULL DEFAULT 0;
CREATE TEMPORARY TABLE merged_history AS
 SELECT torrent,userid,MIN(id) keep_id,SUM(uploaded) up_bytes,SUM(downloaded) down_bytes,
 MAX(finished='yes') done,MAX(seeder='yes') seeding
 FROM snatched GROUP BY torrent,userid HAVING COUNT(*)>1;
UPDATE snatched s JOIN merged_history m ON s.id=m.keep_id
 SET s.uploaded=m.up_bytes,s.downloaded=m.down_bytes,
 s.finished=IF(m.done,'yes','no'),s.seeder=IF(m.seeding,'yes','no');
DELETE s FROM snatched s JOIN merged_history m USING(torrent,userid) WHERE s.id<>m.keep_id;
DROP TEMPORARY TABLE merged_history;
ALTER TABLE snatched DROP INDEX snatch, ADD UNIQUE KEY history(torrent,userid);
CREATE TABLE tracker_daily (
    day_utc DATE NOT NULL, userid BIGINT UNSIGNED NOT NULL, torrent INT UNSIGNED NOT NULL,
    uploaded BIGINT UNSIGNED NOT NULL, downloaded BIGINT UNSIGNED NOT NULL,
    charged BIGINT UNSIGNED NOT NULL, seed_seconds BIGINT UNSIGNED NOT NULL,
    completions INT UNSIGNED NOT NULL,
    PRIMARY KEY(userid,day_utc,torrent), INDEX by_torrent(torrent,day_utc)
) ENGINE=InnoDB;
SET SESSION sql_mode = @old_tracker_mode;
