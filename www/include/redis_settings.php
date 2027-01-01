<?php
const REDIS_SETTINGS_FILE = __DIR__ . '/../../config/cache.json';
const REDIS_DEFAULTS = ['blocks' => 60, 'menu' => 3600, 'details' => 60, 'session' => 1440];

function redisSettings(): array
{
    static $settings;
    if ($settings === null) {
        $file = fopen(REDIS_SETTINGS_FILE, 'rb');
        if (!$file || !flock($file, LOCK_SH)) {
            throw new RuntimeException('Настройки Redis недоступны.');
        }
        try {
            $settings = json_decode(stream_get_contents($file), true, flags: JSON_THROW_ON_ERROR) + REDIS_DEFAULTS;
        } finally {
            fclose($file);
        }
    }
    return $settings;
}

function startClubSession(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    $options = [
        'prefix' => (getenv('REDIS_PREFIX') ?: 'club:') . 'session:' . session_name() . ':',
        'timeout' => 1,
        'read_timeout' => 2,
    ];
    $password = getenv('REDIS_PASSWORD');
    if ($password !== false && $password !== '') {
        $options['auth'] = $password;
    }
    $server = (getenv('REDIS_SESSION_HOST') ?: getenv('REDIS_HOST') ?: 'redis') . ':' . (getenv('REDIS_PORT') ?: '6379');
    ini_set('redis.session.locking_enabled', '1');
    if (!session_start([
        'save_handler' => 'redis',
        'save_path' => 'tcp://' . $server . '?' . http_build_query($options),
        'gc_maxlifetime' => redisSettings()['session'],
    ])) {
        http_response_code(503);
        exit('Хранилище сессий временно недоступно.');
    }
}
