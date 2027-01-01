<?php
declare(strict_types=1);

function databaseSettings(): array
{
    static $settings;
    if ($settings === null) {
        $path = dirname(__DIR__, 2) . '/config/database.json';
        $settings = is_file($path)
            ? json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR)
            : [
                'host' => getenv('DB_HOST') ?: 'db',
                'port' => (int) (getenv('DB_PORT') ?: 3306),
                'name' => getenv('DB_NAME') ?: '555',
                'user' => getenv('DB_USER') ?: 'root',
                'password' => getenv('DB_PASSWORD') === false ? 'root' : getenv('DB_PASSWORD'),
                'charset' => 'utf8mb4',
            ];
    }
    return $settings;
}

function database(): mysqli
{
    global $mysqli;
    // A deployment-specific secrets.php may already supply the connection.
    if (!$mysqli instanceof mysqli) {
        $settings = databaseSettings();
        $db = new mysqli($settings['host'], $settings['user'], $settings['password'],
            $settings['name'], $settings['port']);
        $db->set_charset($settings['charset']);
        $mysqli = $db;
    }

    return $mysqli;
}

$queries = 0;
$querytime = 0.0;
$query_stat = [];

// Legacy callers use false to handle duplicate keys and other SQL errors.
function sql_query(string $query): mysqli_result|bool
{
    global $queries, $querytime, $query_stat;
    $db = database();
    ++$queries;
    $start = hrtime(true);
    try {
        return $db->query($query);
    } catch (mysqli_sql_exception $e) {
        error_log('SQL error ' . $e->getCode());
        return false;
    } finally {
        $seconds = (hrtime(true) - $start) / 1e9;
        $querytime += $seconds;
        if (defined('DEBUG_MODE') && DEBUG_MODE) {
            $query_stat[] = ['seconds' => $seconds, 'query' => $query];
        }
    }
}
