<?php
 //Srinivas Tamada http://9lessons.info
//Load latest update 
require_once 'include/bittorrent.php';

dbconn();
loggedinorreturn();
include_once 'include/Wall_Updates.php';
$Wall = new Wall_Updates(database());
if(isSet($_POST['webcam']))
{
$newdata=$Wall->image($CURUSER["id"]);
if (!$newdata) { exit; }
echo "<img src='uploads/".htmlspecialchars($newdata['image_path'], ENT_QUOTES, 'UTF-8')."'  class='webcam_preview' id='".(int)$newdata['id']."'/>";
}
?>