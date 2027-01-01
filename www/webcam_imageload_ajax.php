 <?php
 //Srinivas Tamada http://9lessons.info
//Load latest update 
require_once 'include/bittorrent.php';

dbconn();
loggedinorreturn();
include_once 'include/Wall_Updates.php';
include_once 'include/tolink.php';
$Wall = new Wall_Updates();
if(isSet($_POST['webcam']))
{
$newdata=$Wall->Get_Upload_Image($CURUSER["id"],0);
echo "<img src='uploads/".htmlspecialchars($newdata['image_path'], ENT_QUOTES, 'UTF-8')."'  class='webcam_preview' id='".(int)$newdata['id']."'/>";
}
?>
