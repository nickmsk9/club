<?php
if (!defined('BLOCK_FILE')) {
 Header("Location: ../index.php");
 exit;
}
global $CURUSER,$lang;

getlang('could');
require_once __DIR__ . '/../include/cloud_func.php';
$blocktitle = $lang['block_could'];
$content = simple_cloud(7, 15);
