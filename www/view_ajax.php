<?php
// Srinivas Tamada http://9lessons.info
// Load latest update 
require_once 'include/bittorrent.php';

dbconn();
loggedinorreturn();
include_once 'include/Wall_Updates.php';
include_once 'include/textlink.php';

$Wall = new Wall_Updates(database());

$msg_id = filter_input(INPUT_POST, 'msg_id', FILTER_VALIDATE_INT);
if ($msg_id > 0) {
    $x = 0;
    include_once('load_comments.php');
}
?>