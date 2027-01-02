<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') exit;
define('IN_TRACKER', true);
require_once __DIR__ . '/../www/include/class/class.redis_cache.php';
require_once __DIR__ . '/../www/include/class/class.cache.php';
require_once __DIR__ . '/../www/include/class/class.redis_chat.php';

function verify(bool $condition, string $test): void
{
    if (!$condition) throw new RuntimeException($test);
}

$prefix = 'test:' . bin2hex(random_bytes(12)) . ':';
putenv("REDIS_PREFIX=$prefix");
$redisCache = new RedisCache();
$redis = $redisCache->connection();
verify($redis && $redis->getOption(Redis::OPT_PREFIX) === $prefix, 'Isolated Redis connection');

$items = [];
for ($i = 1; $i <= 51; ++$i) $items["comment$i"] = "text$i";
$calls = 0;
$render = static function (string $text) use (&$calls): string {
    ++$calls;
    return strtoupper($text);
};

try {
    $cold = $redisCache->rememberMany($items, $render, 60);
    $warm = $redisCache->rememberMany($items, $render, 60);
    verify($cold === $warm && $warm['comment51'] === 'TEXT51' && $calls === 51, 'Cold and warm batch');
    verify($redis->ttl('comment1') > 0, 'Batch expiration');
    $redisCache->delete('comment1', 'comment2');
    verify($redisCache->rememberMany($items, $render, 60) === $cold && $calls === 53, 'Partial batch');

    $redisCache->set('zero', 0, 60);
    verify($redisCache->get('zero') === 0, 'Zero is a cache hit');
    $redisCache->set('torrent_desc1', 'example', 60);
    $enabled = redisSettings()['details'] > 0;
    verify($redisCache->get('torrent_desc1') === ($enabled ? 'example' : false), 'Configured TTL policy');
    $redisCache->delete('torrent_desc1');
    verify($redisCache->get('torrent_desc1') === false, 'Policy key invalidation');

    verify(!cache_check('abc', 60), 'Cold site cache');
    cache_write('abc', ['value' => 1]);
    $before = $redisCache->getCacheReadTimes();
    verify(cache_check('abc', 60) && cache_read('abc') === ['value' => 1] && cache_left('abc', 60) > 0, 'Site cache');
    verify($redisCache->getCacheReadTimes() === $before + 1, 'Single site cache read');

    $chat = new RedisChat($redis);
    $time = time();
    $chat->add(['id' => 1, 'time' => $time]);
    verify(count($chat->messages()) === 1 && $chat->delete(1, $time) && !$chat->messages(), 'Chat');
} finally {
    $redisCache->delete(...array_keys($items));
    $redisCache->delete('zero', 'torrent_desc1', 'site:abc', 'chat:2:messages');
}

putenv('REDIS_HOST=127.0.0.1');
putenv('REDIS_PORT=1');
$offline = new RedisCache();
verify(!$offline->connection() && $offline->rememberMany($items, $render, 60) === $cold, 'Offline rendering');
echo "Redis cache tests passed\n";
