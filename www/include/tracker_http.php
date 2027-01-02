<?php
declare(strict_types=1);

if (!defined('IN_ANNOUNCE')) {
    http_response_code(404);
    exit;
}
ini_set('display_errors', '0');
ignore_user_abort(true);
header('Content-Type: text/plain');
header('Cache-Control: private, no-store');
define('ROOT_PATH', dirname(__DIR__).'/');
require_once __DIR__.'/functions_announce.php';
require_once __DIR__.'/init.php';
require_once __DIR__.'/config.php';

try {
    $ip = trackerAddress($_SERVER['REMOTE_ADDR'] ?? '');
    $key = trackerPasskey($_GET['passkey'] ?? null);
    if ($scrape) {
        $hashes = trackerHashes($_SERVER['QUERY_STRING']);
    } else {
        $q = trackerRequest($_GET);
    }
    $cache = new RedisCache();
    if ($redis = $cache->connection()) {
        try {
            $bucket = 'tracker:rate:'.hash('sha256', $ip).':'.intdiv(time(), 60);
            $count = $redis->incr($bucket);
            if ($count === 1) {
                $redis->expire($bucket, 120);
            }
            if ($count > 600) {
                throw new DomainException('Rate limit exceeded');
            }
        } catch (RedisException $ignored) {
            // The SQL session interval still applies during Redis outages.
        }
    }
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    require __DIR__.'/secrets.php';
    echo $scrape
        ? trackerScrape($mysqli, trackerUser($mysqli,$key,$ip,false), $hashes, time()-(int)($announce_interval*1.3))
        : trackerAnnounce($mysqli,$cache,$key,$ip,$q,$announce_interval);
} catch (DomainException $e) {
    echo 'd14:failure reason'.benc_str($e->getMessage()).'e';
} catch (Throwable $e) {
    error_log('Tracker error '.get_class($e).' #'.$e->getCode().' at '.basename($e->getFile()).':'.$e->getLine());
    echo 'd14:failure reason'.benc_str('Tracker temporarily unavailable').'e';
}
