<?php
require_once __DIR__ . '/include/bittorrent.php';

dbconn();
loggedinorreturn();
include_once 'include/Wall_Updates.php';
include_once 'include/textlink.php';
include_once 'include/Expand_URL.php';

$Wall = new Wall_Updates(database());
if(isSet($_POST['lastid']))
{
$lastid = (int) ($_POST['lastid'] ?? 0);
include('load_messages.php');
}
?>