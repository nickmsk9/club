<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit;
require_once __DIR__.'/../www/include/functions_announce.php';
require_once __DIR__.'/../www/include/tracker_files.php';
const UC_VIP_P = 19, UC_MODERATOR = 50;

function verify($ok, string $test): void {
    if (!$ok) throw new RuntimeException($test);
}

function rejected(callable $fn): void {
    try { $fn(); } catch (DomainException $e) { return; }
    throw new RuntimeException('Invalid input accepted');
}

$key = str_repeat('a',32);
$hash = str_repeat("\xff\0",10);
$q = ['peer_id'=>str_repeat("\0\xfe",10),'info_hash'=>$hash,'port'=>'51413','left'=>'50',
    'uploaded'=>'0','downloaded'=>'0','compact'=>'1','event'=>'started'];
foreach (['left'=>'-1','port'=>'65536','uploaded'=>'1e5','downloaded'=>'9223372036854775808',
          'peer_id'=>[],'info_hash'=>'abc','event'=>'completed','numwant'=>[]] as $k=>$v) {
    rejected(fn()=>trackerRequest([$k=>$v]+$q));
}
verify(trackerHashes('info_hash='.urlencode($hash).'&info_hash='.urlencode(str_repeat('x',20)))
    === [str_repeat('78',20),bin2hex($hash)],'multi scrape');
verify(trackerAddress('::ffff:192.0.2.1') === '192.0.2.1','mapped IPv4');
foreach (['d1:ai1e1:ai2ee','i-0e','i01e','99:a','letrash',str_repeat('l',40).str_repeat('e',40)] as $bad) {
    verify(bdec($bad) === null,'malformed bencode');
}
putenv('TRACKER_ANNOUNCE_URLS=https://one.example/announce.php,https://two.example/announce');
$dict = bdec('d5:nodesle4:infod6:lengthi1e4:name1:x12:piece lengthi4e6:pieces20:'.str_repeat('x',20).'ee');
$old = sha1($dict['value']['info']['string']);
verify(sha1(bdec(trackerDownload($dict,$old,$key))['value']['info']['string']) === $old,'legacy hash');
[$name,$size,$files,$kind,$new,$bytes] = trackerUpload($dict);
$out = bdec(trackerDownload(bdec($bytes),$new,$key))['value'];
verify($out['info']['value']['private']['value'] === '1' && !isset($out['nodes']) && !str_contains($bytes,$key),'private');
verify($out['announce-list']['value'][1]['value'][0]['value'] === "https://two.example/announce?passkey=$key",'backup');
rejected(fn()=>trackerDownload($dict,$new,$key));
$dict['value']['info']['value']['name'] = bdec('2:..');
rejected(fn()=>trackerUpload($dict));
putenv('TRACKER_ANNOUNCE_URLS=http://untrusted.example/announce');
rejected(fn()=>trackerUrls($key));
echo "Protocol and metadata OK\n";

if (!getenv('TRACKER_TEST_HOST')) exit;
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$db = new mysqli(getenv('TRACKER_TEST_HOST'),'root',getenv('TRACKER_TEST_PASSWORD') ?: '');
$schema = 'tracker_test_'.bin2hex(random_bytes(6));
$db->query("CREATE DATABASE $schema");
$db->select_db($schema);
try {
    $db->query("SET sql_mode=''");
    $dump = file_get_contents(__DIR__.'/../555-3.sql');
    preg_match_all('/(?:CREATE|ALTER) TABLE `(?:users|torrents|files|cheaters|peers|snatched)`[^;]*;/', $dump,$matches);
    foreach ($matches[0] as $sql) $db->query($sql);
    $db->query("INSERT INTO snatched(userid,torrent,uploaded) VALUES(3,2,5),(3,2,9)");
    $db->query("SET sql_mode=DEFAULT");
    $db->multi_query(file_get_contents(__DIR__.'/../migrations/20261231_tracker.sql'));
    while ($db->more_results()) $db->next_result();
    verify($db->query('SELECT uploaded FROM snatched')->fetch_row()[0] == 14,'history merge');
    $db->query("SET sql_mode=''");
    $db->query("INSERT INTO users (id,passkey,status) VALUES (1,'$key','confirmed'),(2,REPEAT('b',32),'confirmed')");
    $db->query("INSERT INTO torrents(id,info_hash,modded,free) VALUES(1,'".bin2hex($hash)."','yes',50)");
    $db->query('SET sql_mode=DEFAULT');
    putenv("REDIS_PREFIX=$schema:");
    $cache = new CACHE();
    verify((bool)$cache->connection() === (getenv('EXPECT_REDIS') === '1'),'Redis configuration');
    $ip = '192.0.2.1';
    $send = fn($addr,$changes=[],$token=null)=>bdec(trackerAnnounce($db,$cache,$token ?? $key,$addr,trackerRequest($changes+$q),1800))['value'];
    $send($ip);
    rejected(fn()=>$send($ip,['event'=>'']));
    rejected(fn()=>$send($ip,[],str_repeat('c',32)));
    $db->query("UPDATE users SET passkey_ip='2001:db8::1' WHERE id=1");
    rejected(fn()=>$send($ip));
    $db->query("UPDATE users SET passkey_ip='' WHERE id=1");
    $send('2001:db8::1',['uploaded'=>'100','downloaded'=>'10']);
    $other = str_repeat('b',32);
    $result = $send('192.0.2.2',[],$other);
    verify(strlen($result['peers']['value'])===6 && strlen($result['peers6']['value'])===18,'dual stack');
    verify(count($send('192.0.2.2',['compact'=>'0'],$other)['peers']['value'])===2,'list');
    $done = ['event'=>'completed','left'=>'0','uploaded'=>'150','downloaded'=>'50'];
    $db->query("CREATE TRIGGER reject_stats BEFORE INSERT ON tracker_daily FOR EACH ROW
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='rollback test'");
    try {
        $send($ip,$done);
        throw new RuntimeException('Expected transaction failure');
    } catch (mysqli_sql_exception $e) {
        verify($e->getCode() === 1644,'failure trigger');
    }
    verify($db->query('SELECT uploaded FROM users WHERE id=1')->fetch_row()[0] == 100,'rollback');
    $db->query('DROP TRIGGER reject_stats');
    $send($ip,$done);
    $send('2001:db8::1',$done);
    $stats = $db->query('SELECT uploaded,downloaded,charged,completions FROM tracker_daily WHERE userid=1')->fetch_row();
    verify(array_map('intval',$stats)===[150,50,25,1],'daily stats');
    verify($db->query('SELECT downloaded FROM users WHERE id=1')->fetch_row()[0] == 25,'discount');
    $scrape = bdec(trackerScrape($db,trackerUser($db,$key,$ip,false),[bin2hex($hash)],0));
    verify($scrape['value']['files']['value'][$hash]['value']['downloaded']['value']==='1','scrape');
    $db->query('UPDATE peers SET last_action=last_action-60 WHERE userid=1');
    $send($ip,['event'=>'stopped','uploaded'=>'200']+$done);
    $send($ip,['event'=>'stopped','uploaded'=>'200']+$done);
    verify($db->query('SELECT uploaded FROM snatched WHERE userid=1')->fetch_row()[0] == 200,'stop');
    verify($db->query('SELECT SUM(seed_seconds) FROM tracker_daily WHERE userid=1')->fetch_row()[0] >= 60,'seeding time');
    $db->query("UPDATE users SET enabled='no' WHERE id=2");
    rejected(fn()=>$send('192.0.2.2',[],$other));
    $db->query("UPDATE torrents SET banned='yes'");
    rejected(fn()=>$send($ip));
    $db->begin_transaction();
    $dir = sys_get_temp_dir().'/'.$schema;
    mkdir($dir,0700);
    trackerPublish($db,$dir,1,$bytes,$files);
    verify(file_get_contents($dir.'/1.torrent')===$bytes,'publish');
    unlink($dir.'/1.torrent');
    rmdir($dir);
    require_once __DIR__.'/../www/include/tracker_cleanup.php';
    trackerCleanup($db,time()+10);
    verify($db->query('SELECT leechers FROM torrents')->fetch_row()[0] == 0,'expired');
    echo "Migration and accounting OK\n";
} finally {
    $db->query("DROP DATABASE $schema");
}
