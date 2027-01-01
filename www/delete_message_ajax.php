<?php
require_once __DIR__ . '/include/bittorrent.php';

dbconn();
loggedinorreturn();

include_once 'include/Wall_Updates.php';

$Wall = new Wall_Updates(database());
if(isSet($_POST['msg_id']))
{
$msg_id = (int) ($_POST['msg_id'] ?? 0);
$data=$Wall->deleteUpdate($CURUSER["id"],$msg_id);
echo $data;

}
?>