<?php
require_once __DIR__ . '/include/bittorrent.php';

dbconn();
loggedinorreturn();
include_once 'include/Wall_Updates.php';
include_once 'include/textlink.php';
include_once 'include/Expand_URL.php';

$Wall = new Wall_Updates(database());
if(is_string($_POST['update'] ?? null) && is_string($_POST['uploads'] ?? ''))
{
$update=$_POST['update'];
$uploads=$_POST['uploads'] ?? '';
$data=$Wall->insertUpdate($CURUSER["id"],$update,$uploads);

if($data)
{
$msg_id=$data['msg_id'];
$orimessage=$data['message'];
$message=format_comment($data['message']);
$time=$data['created'];
$uid=$data['uid_fk'];
$username=$data['username'];
$face=$Wall->profilePic($uid);
  // End Avatar
?>
<div class="stbody" id="stbody<?php echo $msg_id;?>">
<div class="stimg">
<img src="<?php echo $face;?>" class='big_face' alt='<?php echo $username; ?>'/>
</div> 
<div class="sttext">
<a class="stdelete" href="#" id="<?php echo $msg_id;?>" title='Удалить'></a>
<b><a href="<?php echo $DEFAULTBASEURL."/user/id".$uid; ?>"><?php echo $username;?></a></b> <?php echo $message;  ?>
<?php
 if (!empty($data["uploads"]))
{
echo "<div style='margin-top:10px'>";
$uploads_array=explode(',', $data['uploads']);
$uploads=implode(',',array_unique($uploads_array));
$s = explode(",", $uploads);
foreach($s as $a)
{
 $newdata=$Wall->image($uid, (int) $a);
 if($newdata)
echo "<img src='uploads/".$newdata['image_path']."' class='imgpreview'/>";
}
echo "</div>";
 }
  ?>
<div class="sttime"><?php echo om_ago($time);?> | <a href='#' class='commentopen' id='<?php echo $msg_id;?>' title='Comment'>Комментировать </a></div> 
<div id="stexpandbox">
<div id="stexpand">
	<?php
	if(textlink($orimessage))
	{
	$link =textlink($orimessage);
	echo Expand_URL($link);
	}
	?>	
	
</div>
</div>
<div class="commentcontainer" id="commentload<?php echo $msg_id;?>">

</div>
<div class="commentupdate" style='display:none' id='commentbox<?php echo $msg_id;?>'>
<div class="stcommentimg">
<img src="<?php echo $face;?>" class='small_face'/>
</div> 
<div class="stcommenttext" >
<form method="post" action="">
<textarea name="comment" class="comment" maxlength="200"  id="ctextarea<?php echo $msg_id;?>"></textarea>
<br />
<input type="submit"  value=" Отправить "  id="<?php echo $msg_id;?>" class="comment_button"/>
</form>
</div>
</div>
</div> 
</div>
<?php
}
}
?>