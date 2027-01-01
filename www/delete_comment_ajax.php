<?php
require_once __DIR__ . '/include/bittorrent.php';

dbconn();
loggedinorreturn();
include_once 'include/Wall_Updates.php';

$Wall = new Wall_Updates(database());
if(isSet($_POST['com_id']))
{
$com_id = (int) ($_POST['com_id'] ?? 0);
$data=$Wall->deleteComment($CURUSER["id"],$com_id);
echo $data;

}
?>