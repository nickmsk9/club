<?php
require_once __DIR__ . '/include/bittorrent.php';
dbconn();
loggedinorreturn();
if (get_user_class() < UC_SYSOP) {
    http_response_code(403);
    exit('Нет доступа.');
}
header('Cache-Control: no-store');
stdhead('Redis');
begin_main_frame();
begin_frame('Redis');
try {
    $info = $redisCache->connection()?->info();
} catch (RedisException $e) {
    $info = false;
}
if (!$info) {
    echo 'Статистика Redis недоступна.';
} else {
    $fields = [
        'redis_version' => 'Версия',
        'uptime_in_seconds' => 'Время работы (с)',
        'connected_clients' => 'Подключения',
        'used_memory_human' => 'Занятая память',
        'maxmemory_human' => 'Лимит памяти',
        'keyspace_hits' => 'Попадания в кеш',
        'keyspace_misses' => 'Промахи',
        'evicted_keys' => 'Вытесненные ключи',
    ];
    foreach ($fields as $key => $label) {
        echo $label . ' — ' . htmlspecialchars((string)($info[$key] ?? '—')) . '<br>';
    }
}
end_frame();
end_main_frame();
stdfoot();
