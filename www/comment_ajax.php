<?php
require_once __DIR__ . '/include/bittorrent.php';

dbconn();
loggedinorreturn();
include_once 'include/Wall_Updates.php';
include_once 'include/textlink.php';


$Wall = new Wall_Updates(database());
if (classAllows('comment') && is_string($_POST['comment'] ?? null) && (int) ($_POST['msg_id'] ?? 0) > 0)
{
$comment=$_POST['comment'];

$msg_id = (int) ($_POST['msg_id'] ?? 0);
$cdata=$Wall->insertComment($CURUSER["id"],$msg_id,$comment);
if($cdata)
{
$com_id=$cdata['com_id'];
 $comment=format_comment($cdata['comment'] );
 $time=$cdata['created'];
 $username=$cdata['username'];
 $uid=$cdata['uid_fk'];
 // User Avatar
 if(!empty($gravatar))
 $cface=$Wall->gravatar($uid);
 else
 $cface=$Wall->profilePic($uid);
  // End Avatar
 ?>
<div class="stcommentbody" id="stcommentbody<?php echo $com_id; ?>">
<div class="stcommentimg">
<img src="<?php echo $cface; ?>" class='small_face' alt='<?php echo $username; ?>'/>
</div> 
<div class="stcommenttext">
<a class="stcommentdelete" href="#" id='<?php echo $com_id; ?>'></a>
<b><a href="<?php echo $DEFAULTBASEURL."/user/id".$uid; ?>"><?php echo $username; ?></a></b> <?php echo $comment; ?>
<div class="stcommenttime"><?php $time; ?></div> 
</div>
</div>
<?php
}
}
?>