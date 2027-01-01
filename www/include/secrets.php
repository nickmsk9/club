<?php
declare(strict_types=1);


$cookie_domain = getenv('COOKIE_DOMAIN') ?: 'animeclub.local';

require_once __DIR__ . '/database.php';
$mysql_db = databaseSettings()['name'];
$mysqli = database();
