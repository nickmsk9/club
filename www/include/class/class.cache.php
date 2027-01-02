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
    private static array $created = [];

    public static function check(string $key, int $ttl): bool
    {
        global $redisCache;
        self::$ttl[$key] = $ttl;
        unset(self::$pending[$key], self::$created[$key]);
        if (($_GET['no_cache'] ?? '') == 1) {
            return false;
        }
        $entry = $redisCache->get('site:' . $key);
        if (!is_array($entry) || !array_key_exists('data', $entry) || ($entry['created'] ?? 0) <= time() - $ttl) {
            return false;
        }
        self::$created[$key] = $entry['created'];
        self::$pending[$key] = $entry;
        return true;
    }

    public static function read(string $key)
    {
        global $redisCache;
        $entry = self::$pending[$key] ?? $redisCache->get('site:' . $key);
        unset(self::$pending[$key]);
        return $entry['data'] ?? false;
    }

    public static function write(string $key, $data): void
    {
        global $redisCache;
        unset(self::$pending[$key]);
        self::$created[$key] = time();
        $redisCache->set('site:' . $key, ['created' => self::$created[$key], 'data' => $data], self::$ttl[$key] ?? 600);
    }

    public static function left(string $key, int $ttl): int
    {
        global $redisCache;
        $created = self::$created[$key] ?? ($redisCache->get('site:' . $key)['created'] ?? 0);
        return max(0, $created + $ttl - time());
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
    return SiteCache::left($file, $time);
}
