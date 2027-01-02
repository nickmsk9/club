<?php
require_once dirname(__DIR__) . '/redis_settings.php';

final class RedisCache
{
    private ?Redis $redis = null;
    private int $cacheReadTimes = 0;
    private int $cacheWriteTimes = 0;
    private array $keyHits = ['read' => [], 'write' => []];

    public function __construct() {
        if (!class_exists(Redis::class)) {
            return;
        }
        try {
            $redis = new Redis();
            $host = getenv('REDIS_HOST') ?: 'redis';
            $port = (int)(getenv('REDIS_PORT') ?: 6379);
            if (!@$redis->connect($host, $port, 0.25, null, 0, 0.5)) {
                return;
            }
            $password = getenv('REDIS_PASSWORD');
            if ($password !== false && $password !== '' && !$redis->auth($password)) {
                return;
            }
            $redis->setOption(Redis::OPT_PREFIX, getenv('REDIS_PREFIX') ?: 'club:');
            $redis->setOption(Redis::OPT_SERIALIZER, Redis::SERIALIZER_PHP);
            $this->redis = $redis;
        } catch (RedisException $e) {
            $this->disable();
        }
    }

    private function disable(): void {
        $this->redis = null;
        error_log('Redis недоступен, кеш отключён до конца запроса.');
    }

    public function connection(): ?Redis {
        return $this->redis;
    }

    private function policyGroup(string $key): ?string {
        if (str_starts_with($key, 'blocks:html:block-menu.php:')) return 'menu';
        if (str_starts_with($key, 'blocks:') && $key !== 'blocks:release-version') return 'blocks';
        if (preg_match('/^(torrent_|torrent_desc|comment_count)[0-9]+$/D', $key)) return 'details';
        return null;
    }

    private function policyKey(string $key, string $group): string {
        return 'cache:' . (redisSettings()['generation'] ?? '1') . ':' . $group . ':' . $key;
    }


    private function key(string $key): string
    {
        $group = $this->policyGroup($key);
        return $group ? $this->policyKey($key, $group) : $key;
    }

    private function record(string $operation, string $key): void
    {
        $this->keyHits[$operation][$key] = ($this->keyHits[$operation][$key] ?? 0) + 1;
    }

    public function get(string $key): mixed
    {
        if (!$this->redis) return false;
        $group = $this->policyGroup($key);
        if ($group) {
            if (!redisSettings()[$group]) return false;
            $key = $this->policyKey($key, $group);
        }
        try {
            $value = $this->redis->get($key);
            $this->cacheReadTimes++;
            $this->record('read', $key);
            return $value;
        } catch (RedisException) {
            $this->disable();
            return false;
        }
    }

    public function set(string $key, mixed $value, int $ttl = 3600): void
    {
        if (!$this->redis) return;
        $group = $this->policyGroup($key);
        if ($group) {
            $ttl = redisSettings()[$group];
            if (!$ttl) return;
            $key = $this->policyKey($key, $group);
        }
        try {
            if ($ttl > 0) $this->redis->setex($key, $ttl, $value);
            else $this->redis->set($key, $value);
            $this->cacheWriteTimes++;
            $this->record('write', $key);
        } catch (RedisException) {
            $this->disable();
        }
    }

    public function delete(string ...$keys): void
    {
        if (!$this->redis || !$keys) return;
        try {
            $this->redis->del(array_map($this->key(...), $keys));
        } catch (RedisException) {
            $this->disable();
        }
    }

    // Один MGET для списка, один пакет SETEX только для отсутствующих значений.
    public function rememberMany(array $items, callable $render, int $ttl): array
    {
        if (!$items) return [];
        if (!$this->redis) return array_map($render, $items);
        $keys = [];
        $lifetimes = [];
        foreach ($items as $name => $item) {
            $group = $this->policyGroup($name);
            $seconds = $group ? redisSettings()[$group] : $ttl;
            if ($seconds > 0) {
                $keys[$name] = $group ? $this->policyKey($name, $group) : $name;
                $lifetimes[$name] = $seconds;
            }
        }
        $values = [];
        if ($keys) {
            try {
                $hits = $this->redis->mGet(array_values($keys));
                if ($hits === false) throw new RedisException('MGET failed');
                $values = array_combine(array_keys($keys), $hits);
                $this->cacheReadTimes += count($keys);
                foreach ($keys as $key) $this->record('read', $key);
            } catch (RedisException) {
                $this->disable();
            }
        }
        $writes = [];
        foreach ($items as $name => $item) {
            if (($values[$name] ?? false) !== false) continue;
            $values[$name] = $render($item);
            if (isset($keys[$name])) $writes[$name] = $values[$name];
        }
        if ($writes && $this->redis) {
            try {
                $pipe = $this->redis->multi(Redis::PIPELINE);
                foreach ($writes as $name => $value) {
                    $pipe->setex($keys[$name], $lifetimes[$name], $value);
                }
                $result = $pipe->exec();
                if ($result === false || in_array(false, $result, true)) {
                    throw new RedisException('SETEX pipeline failed');
                }
                $this->cacheWriteTimes += count($writes);
                foreach ($writes as $name => $_) $this->record('write', $keys[$name]);
            } catch (RedisException) {
                $this->disable();
            }
        }
        return $values;
    }

    function getCacheReadTimes() {
        return $this->cacheReadTimes;
    }

    function getCacheWriteTimes() {
        return $this->cacheWriteTimes;
    }

    function getKeyHits($type = 'read') {
        return $this->keyHits[$type] ?? [];
    }
}
