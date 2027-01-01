<?php
require_once dirname(__DIR__) . '/redis_settings.php';

/**
 * Класс CACHE — реализует кэширование страниц и данных
 */
class CACHE {

    // Включено ли кэширование
    public $isEnabled = 0;

    // Флаг принудительной очистки кэша
    public $clearCache = 0;

    // Язык текущей сессии/страницы
    public $language = 'en';

    // Структура данных для кэширования страниц (таблицы)
    public $Page = [];

    // Номер текущей строки (строка может содержать несколько "частей")
    public $Row = 1;

    // Номер части внутри строки
    public $Part = 0;

    // Ключ, по которому сохраняется страница в Redis
    public $MemKey = "";

    // Время жизни кэша (секунды)
    public $Duration = 0;

    // Статистика: сколько раз читался кэш
    public $cacheReadTimes = 0;

    // Статистика: сколько раз писался кэш
    public $cacheWriteTimes = 0;

    // Массив с количеством обращений к ключам
    public $keyHits = ['read' => [], 'write' => []];

    // Используется для мультиязычного контента
    public $languageFolderArray = [];

    private ?Redis $redis = null;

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
            $this->isEnabled = 1;
        } catch (RedisException $e) {
            $this->disable();
        }
    }

    private function disable(): void {
        $this->redis = null;
        $this->isEnabled = 0;
        error_log('Redis недоступен, кеш отключён до конца запроса.');
    }

    public function connection(): ?Redis {
        return $this->redis;
    }

    // -------------------- Сеттеры и геттеры --------------------

    function getIsEnabled() {
        return $this->isEnabled;
    }

    function setClearCache($isEnabled) {
        $this->clearCache = $isEnabled;
    }

    function getClearCache() {
        return $this->clearCache;
    }

    function setLanguage($language) {
        $this->language = $language;
    }

    function getLanguage() {
        return $this->language;
    }

    function setLanguageFolderArray($arr) {
        $this->languageFolderArray = $arr;
    }

    function getLanguageFolderArray() {
        return $this->languageFolderArray;
    }

    // -------------------- Работа со страницами --------------------

    /**
     * Подготовка новой страницы для кэширования
     */
    function new_page($MemKey = '', $Duration = 3600, $Lang = true) {
        $this->MemKey = $Lang ? $this->language . "_" . $MemKey : $MemKey;
        $this->Duration = $Duration;
        $this->Row = 1;
        $this->Part = 0;
        $this->Page = [];
    }

    function add_row() {
        $this->Part = 0;
        $this->Page[$this->Row] = [];
    }

    function end_row() {
        $this->Row++;
    }

    function add_part() {
        ob_start(); // Начинаем буферизацию части вывода
    }

    function end_part() {
        $this->Page[$this->Row][$this->Part++] = ob_get_clean(); // Сохраняем буферизированную часть
    }

    function add_whole_row() {
        $this->Part = 0;
        $this->Page[$this->Row] = [];
        ob_start();
    }

    function end_whole_row() {
        $this->Page[$this->Row++][$this->Part] = ob_get_clean();
    }

    function set_row_value($Key, $Value) {
        $this->Page[$this->Row][$Key] = $Value;
    }

    function set_constant_value($Key, $Value) {
        $this->Page[$Key] = $Value;
    }

    function break_loop() {
        // Маркер конца цикла — ставится false в текущую строку
        if (!empty($this->Page)) {
            $this->Page[$this->Row++] = false;
        }
    }

    // -------------------- Кэш-операции --------------------

    function lock($Key) {
        $this->cache_value('lock_' . $Key, 'true', 3600);
    }

    function unlock($Key) {
        $this->delete_value('lock_' . $Key);
    }

    /**
     * Сохраняем собранную страницу в кэш
     */
    function cache_page() {
        $this->cache_value($this->MemKey, $this->Page, $this->Duration);
        $this->Row = 0;
        $this->Part = 0;
    }

    function setup_page() {
        $this->Row = 0;
        $this->Part = 0;
    }

    /**
     * Запись значения в кэш
     */
    private function policyGroup(string $key): ?string {
        if (str_starts_with($key, 'blocks:html:block-menu.php:')) return 'menu';
        if (str_starts_with($key, 'blocks:') && $key !== 'blocks:release-version') return 'blocks';
        if (preg_match('/^(torrent_|torrent_desc|comment_count)[0-9]+$/D', $key)) return 'details';
        return null;
    }

    private function policyKey(string $key, string $group): string {
        return 'cache:' . (redisSettings()['generation'] ?? '1') . ':' . $group . ':' . $key;
    }

    function cache_value($Key, $Value, $Duration = 3600) {
        if (!$this->isEnabled) return;

        if ($group = $this->policyGroup($Key)) {
            $Duration = redisSettings()[$group];
            if (!$Duration) return;
            $Key = $this->policyKey($Key, $group);
        }
        $this->cacheWriteTimes++;
        try {
            if ($Duration > 0) {
                $this->redis->setex($Key, (int)$Duration, $Value);
            } else {
                $this->redis->set($Key, $Value);
            }
        } catch (RedisException $e) {
            $this->disable();
            return;
        }
        $this->keyHits['write'][$Key] = ($this->keyHits['write'][$Key] ?? 0) + 1;
    }

    /**
     * Чтение значения из кэша
     */
    function get_value($Key) {
        if (!$this->isEnabled) return false;

        if ($this->getClearCache()) {
            $this->delete_value($Key);
            return false;
        }

        if ($group = $this->policyGroup($Key)) {
            if (!redisSettings()[$group]) return false;
            $Key = $this->policyKey($Key, $group);
        }
        try {
            $value = $this->redis->get($Key);
        } catch (RedisException $e) {
            $this->disable();
            return false;
        }
        $this->cacheReadTimes++;
        $this->keyHits['read'][$Key] = ($this->keyHits['read'][$Key] ?? 0) + 1;

        return $value;
    }

    function delete_value($Key) {
        if ($this->isEnabled) {
            try {
                $group = $this->policyGroup($Key);
                $this->redis->del($group ? $this->policyKey($Key, $group) : $Key);
            } catch (RedisException $e) {
                $this->disable();
            }
        }
    }

    // -------------------- Навигация по странице --------------------

    function next_row() {
        $this->Row++;
        $this->Part = 0;

        if (!isset($this->Page[$this->Row]) || $this->Page[$this->Row] === false) {
            return false;
        }

        return count($this->Page[$this->Row]) === 1
            ? $this->Page[$this->Row][0]
            : $this->Page[$this->Row];
    }

    function next_part() {
        return $this->Page[$this->Row][$this->Part++] ?? null;
    }

    function get_row_value($Key) {
        return $this->Page[$this->Row][$Key] ?? null;
    }

    function get_constant_value($Key) {
        return $this->Page[$Key] ?? null;
    }

    /**
     * Пытаемся загрузить закэшированную страницу
     */
    function get_page() {
        $result = $this->get_value($this->MemKey);
        if ($result !== false) {
            $this->Page = $result;
            $this->Row = 0;
            $this->Part = 0;
            return true;
        }
        return false;
    }

    // -------------------- Статистика --------------------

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
