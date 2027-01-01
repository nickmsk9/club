<?php
if (getenv('INSTALL_TOKEN') && !is_file(dirname(__DIR__) . '/config/database.json')) {
    header('Location: install.php');
    exit;
}
require_once __DIR__ . '/include/bittorrent.php';
dbconn(true);
stdhead($lang['homepage']);
stdfoot();
