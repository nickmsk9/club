<?php 
if (!defined('BLOCK_FILE')) { 
 Header("Location: ../index.php"); 
 exit; 
} 




$users = array();
$res = blockRows('birthdays:' . date('md'), 600,
    "SELECT id, username, class, warned, gender, enabled, parked, donor FROM users WHERE birthday LIKE "
    . sqlesc('%-' . date('m-d')));

$content = "";
foreach($res as $arr) 
{
    $username = get_user_class_color($arr["class"], $arr["username"]). get_user_icons($arr,false);
    $id = (int)$arr["id"];
    $users[] = "<a href='user/id$id'>" . $username . "</a>";
}
if (count($users) === 0) {
    $content = "Никто сегодня не родился";
} else {
    $content = implode(", ", $users);
}




?> 
