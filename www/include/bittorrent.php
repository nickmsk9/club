<?php

define('IN_TRACKER', true);
define('FILE', $_SERVER['PHP_SELF']);
define('ROOT_PATH', dirname(__DIR__) . '/');

ignore_user_abort(true);
set_time_limit(0);

function timer(): float
{
    return microtime(true);
}

$tstart = timer();
$rootpath = ROOT_PATH;
require_once __DIR__ . '/core.php';
require_once __DIR__ . '/ctracker.php';
