<?php
declare(strict_types=1);

$mysql_db = getenv('DB_NAME') ?: '555';
$cookie_domain = getenv('COOKIE_DOMAIN') ?: 'animeclub.local';

require_once __DIR__ . '/database.php';
$mysqli = database();
