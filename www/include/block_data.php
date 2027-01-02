<?php
if (!defined('IN_TRACKER')) {
    exit;
}

// В Redis храним данные, а права, оформление и ссылки применяем при каждом выводе.
function blockCached(string $key, int $ttl, callable $load)
{
    global $redisCache;
    $key = 'blocks:' . $key;
    if (($_GET['no_cache'] ?? '') != 1) {
        $value = $redisCache->get($key);
        if ($value !== false) {
            return $value;
        }
    }
    $value = $load();
    $redisCache->set($key, $value, $ttl);
    return $value;
}

function blockRows(string $key, int $ttl, string $sql): array
{
    return blockCached($key, $ttl, static function () use ($sql) {
        $result = sql_query($sql) or sqlerr(__FILE__, __LINE__);
        return $result->fetch_all(MYSQLI_ASSOC);
    });
}

function forgetBlocks(string ...$keys): void
{
    global $redisCache;
    $redisCache->delete(...array_map(static fn($key) => 'blocks:' . $key, $keys));
}

function forgetReleaseBlocks(): void
{
    global $redisCache;
    // Одна смена версии сбрасывает все страницы без перебора ключей Redis.
    $redisCache->set('blocks:release-version', bin2hex(random_bytes(8)), 86400);
    forgetBlocks('pending', 'help', 'topten', 'top:owners', 'stats', 'tags');
}

function homeReleases(int $page = 0): array
{
    global $redisCache;
    $version = $redisCache->get('blocks:release-version') ?: 'initial';
    $key = "releases:$version";
    $count = (int)blockRows("$key:count", 30, "SELECT COUNT(*) AS n FROM torrents WHERE " . HOME_RELEASE_FILTER)[0]['n'];
    $page = max(0, min($page, intdiv(max(0, $count - 1), 7)));
    $rows = blockRows("$key:$page", 30, "SELECT id, name, descr, image1, owner, owner_name, owner_class,
        size, seeders, leechers, times_completed, comments, filename FROM torrents WHERE "
        . HOME_RELEASE_FILTER . ' ORDER BY ' . HOME_RELEASE_ORDER . ' LIMIT ' . ($page * 7) . ',7');
    return [$count, $rows, $page];
}

function blockNews(): array
{
    return blockRows('news', 600, 'SELECT id, added, subject, body FROM news ORDER BY added DESC, id DESC LIMIT 11');
}

function blockTopics(): array
{
    return blockRows('topics', 60, "SELECT t.id, t.subject, t.views, t.userid, f.id AS fid, f.name AS fname,
        (SELECT COUNT(*) FROM posts WHERE topicid=t.id) AS posts_c, a.username AS author,
        u.id AS uid, u.username AS uname, u.class AS uclass
        FROM topics t JOIN forums f ON f.id=t.forumid LEFT JOIN users a ON a.id=t.userid
        LEFT JOIN posts p ON p.id=t.lastpost LEFT JOIN users u ON u.id=p.userid
        ORDER BY t.lastpost DESC, t.id DESC LIMIT 20");
}

function blockVisitorsToday(): array
{
    return blockRows('today:' . date('Ymd'), 60,
        "SELECT id, gender, username, class FROM users WHERE hiden='no' AND last_access >= "
        . sqlesc(date('Y-m-d 00:00:00')) . ' ORDER BY last_access DESC');
}

function blockGuestCount(): int
{
    global $redisCache, $CURUSER;
    static $count;
    if (isset($count)) {
        return $count;
    }
    $now = time();
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $guest = empty($CURUSER['id']) && filter_var($ip, FILTER_VALIDATE_IP);
    $redis = $redisCache->connection();
    if ($redis) {
        try {
            $key = 'blocks:guests';
            $redis->zRemRangeByScore($key, '-inf', (string)($now - 300));
            if ($guest) {
                $redis->zAdd($key, $now, hash('sha256', $ip));
                $redis->expire($key, 300);
            }
            $size = $redis->zCard($key);
            if ($size !== false) {
                return $count = $size;
            }
        } catch (RedisException $e) {
            // При отказе Redis используем прежнюю таблицу гостей.
        }
    }
    $cutoff = $now - 300;
    sql_query("DELETE FROM guests WHERE time_accessed <= $cutoff");
    if ($guest) {
        // В старой таблице guests.ip хранится максимум 15 символов.
        $token = sqlesc(substr(hash('sha256', $ip), 0, 15));
        sql_query("UPDATE guests SET time_accessed=$now WHERE ip=$token");
        if (!sql_query("SELECT 1 FROM guests WHERE ip=$token LIMIT 1")->num_rows) {
            sql_query("INSERT INTO guests (ip,time_accessed,browser,loc) VALUES ($token,$now,'','')");
        }
    }
    return $count = (int)sql_query('SELECT COUNT(DISTINCT ip) FROM guests')->fetch_row()[0];
}

function blockPreferenceKey(bool $create = false): ?string
{
    global $CURUSER;
    if (!empty($CURUSER['id'])) {
        return 'blocks:hidden:user:' . (int)$CURUSER['id'];
    }
    $token = $_COOKIE['block_guest'] ?? '';
    if (!is_string($token) || !preg_match('/^[a-f0-9]{32}$/D', $token)) {
        if (!$create) {
            return null;
        }
        $token = bin2hex(random_bytes(16));
        $_COOKIE['block_guest'] = $token;
        setcookie('block_guest', $token, [
            'expires' => time() + 31536000, 'path' => '/', 'httponly' => true,
            'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off', 'samesite' => 'Lax',
        ]);
    }
    return 'blocks:hidden:guest:' . $token;
}

function blockCookieName(): string
{
    global $CURUSER;
    return 'block_state_' . (int)($CURUSER['id'] ?? 0);
}

function hiddenBlockIds(): array
{
    global $redisCache;
    static $hidden = [];
    $name = blockCookieName();
    if (isset($hidden[$name])) {
        return $hidden[$name];
    }

    $states = $pending = [];
    $cookie = $_COOKIE[$name] ?? null;
    if (is_string($cookie)) {
        // Число — локальная копия, h/s — ещё не подтверждённое скрытие/раскрытие.
        foreach (explode('.', $cookie) as $part) {
            if (preg_match('/^([hs]?)([1-9][0-9]{0,9})$/D', $part, $match)) {
                if ($match[1] === '') {
                    $states[(int)$match[2]] = true;
                } else {
                    $pending[(int)$match[2]] = $match[1] === 'h';
                }
            }
        }
    } elseif (is_string($_COOKIE['hb'] ?? null)) {
        // Старый формат hb содержал только пары ID => ID. Не десериализуем cookie.
        preg_match_all('/i:(\d+);(?:i:\1;|s:\d+:"\1";)/', $_COOKIE['hb'], $pairs);
        foreach ($pairs[1] as $id) {
            $states[(int)$id] = true;
        }
    }

    $key = blockPreferenceKey();
    if ($key && ($redis = $redisCache->connection())) {
        try {
            foreach ($redis->hGetAll($key) ?: [] as $id => $value) {
                $states[(int)$id] = (bool)$value;
            }
        } catch (RedisException $e) {
            // До восстановления Redis используем копию из браузера.
        }
    }
    return $hidden[$name] = array_keys(array_filter($pending + $states));
}
