<?php
require_once __DIR__ . '/include/bittorrent.php';
dbconn();
header('Cache-Control: no-store');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit;
}
if (isset($_POST['scope']) && $_POST['scope'] !== blockCookieName()) {
    http_response_code(409);
    exit;
}
$bid = filter_input(INPUT_POST, 'bid', FILTER_VALIDATE_INT);
$type = $_POST['type'] ?? '';
if (!$bid || !in_array($type, ['hide', 'show'], true)) {
    http_response_code(400);
    exit;
}
$blocks = array_column(activeBlocks(), null, 'bid');
$block = $blocks[$bid] ?? null;
if (!$block || !canViewBlock($block) || ($block['allow_hide'] !== 'yes' && get_user_class() < UC_ADMINISTRATOR)) {
    http_response_code(403);
    exit;
}

try {
    $redis = $redisCache->connection();
    if (!$redis) {
        http_response_code(503);
        exit;
    }
    $key = blockPreferenceKey(true);
    // Явное значение 0 отличает раскрытый блок от отсутствующего ключа.
    $ok = $redis->hSet($key, (string)$bid, (int)($type === 'hide')) !== false
        && $redis->expire($key, 31536000);
    http_response_code($ok ? 204 : 503);
} catch (RedisException $e) {
    http_response_code(503);
}
