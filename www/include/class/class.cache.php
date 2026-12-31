<?php
if (!defined('IN_TRACKER')) {
    exit;
}

// Совместимость с парой cache_check()/cache_read(). Между вызовами ключ
// может истечь или быть вытеснен, поэтому читаем Redis один раз.
final class SiteCache
{
    private static array $ttl = [];
    private static array $pending = [];

    public static function check(string $key, int $ttl): bool
    {
        global $mcache;
        self::$ttl[$key] = $ttl;
        unset(self::$pending[$key]);
        if (($_GET['no_cache'] ?? '') == 1) {
            return false;
        }
        $entry = $mcache->get_value('site:' . $key);
        if (!is_array($entry) || ($entry['created'] ?? 0) <= time() - $ttl) {
            return false;
        }
        self::$pending[$key] = $entry;
        return true;
    }

    public static function read(string $key)
    {
        global $mcache;
        $entry = self::$pending[$key] ?? $mcache->get_value('site:' . $key);
        unset(self::$pending[$key]);
        return $entry['data'] ?? false;
    }

    public static function write(string $key, $data): void
    {
        global $mcache;
        unset(self::$pending[$key]);
        $mcache->cache_value('site:' . $key, ['created' => time(), 'data' => $data], self::$ttl[$key] ?? 600);
    }
}

function cache_check($file, $time) {
    return SiteCache::check($file, $time);
}

function cache_read($file) {
    return SiteCache::read($file);
}

function cache_write($file, $data) {
    SiteCache::write($file, $data);
}

function cache_left($file, $time) {
    global $mcache;
    $entry = $mcache->get_value('site:' . $file);
    return $entry ? max(0, $entry['created'] + $time - time()) : 0;
}
