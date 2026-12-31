<?php
if (PHP_SAPI !== 'cli') {
    exit;
}
require_once __DIR__ . '/../www/include/class/class.mcache.php';
require_once __DIR__ . '/../www/include/class/class.redis_chat.php';

function check(bool $ok, string $test): void {
    if (!$ok) {
        throw new RuntimeException($test);
    }
}

putenv('REDIS_PREFIX=club-test:' . bin2hex(random_bytes(8)) . ':');
$cache = new CACHE();
$redis = $cache->connection();
check($redis !== null, 'Redis connection');
try {
    $data = ['тест', 0, null, false, "binary\0\xff"];
    $cache->cache_value('test', $data, 60);
    check((new CACHE())->get_value('test') === $data, 'cross-connection data');
    check($redis->ttl('test') > 0 && $redis->ttl('test') <= 60, 'expiry');
    $cache->cache_value('test', 0, 0);
    check($redis->ttl('test') === -1 && $cache->get_value('test') === 0, 'persistent zero');
    $cache->delete_value('test');
    check($cache->get_value('test') === false, 'delete');
    $cache->new_page('page', 60);
    $cache->add_whole_row();
    echo 'строка';
    $cache->end_whole_row();
    $cache->cache_page();
    check($cache->get_page() && $cache->next_row() === 'строка', 'page');
    $chat = new RedisChat($redis);
    for ($i = 1; $i <= 27; $i++) {
        $chat->add(['id' => $i, 'message' => 'Привет', 'time' => time()]);
    }
    check(array_column($chat->messages(), 'id') === range(27, 3), 'chat order and limit');
    $time = $chat->messages()[12]['time'];
    check(!$chat->delete(15, $time - 1), 'stale delete');
    check($chat->delete(15, $time), 'chat removal');
    check(count($chat->messages()) === 24 && !in_array(15, array_column($chat->messages(), 'id')), 'chat delete');
    $chat->add(['id' => 28, 'time' => time() - 86401]);
    check(count($chat->messages()) === 24, 'chat expiry');
} finally {
    $redis->del('test', 'en_page', 'chat:2:messages');
}
putenv('REDIS_HOST=127.0.0.1');
putenv('REDIS_PORT=1');
$offline = new CACHE();
$offline->cache_value('test', 123);
$offline->delete_value('test');
check(!$offline->getIsEnabled() && $offline->get_value('test') === false, 'offline cache');
echo "Redis OK\n";
