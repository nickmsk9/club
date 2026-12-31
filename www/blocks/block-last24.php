<?php
if (!defined('BLOCK_FILE')) {
 Header("Location: ../index.php");
 exit;
}
global $CURUSER ,$lang;
$blocktitle = "Посетители за сегодня";

$todayactive = "";
$usersactivetoday = 0;

$res = blockVisitorsToday();

foreach ($res as $arr) 
{  

 

    if ($todayactive) 
        $todayactive .= ", "; 

    $uid = (int)$arr["id"];
    $uname = get_user_class_color($arr["class"], $arr["username"]);
    $todayactive .= "<a href='user/id$uid'>$uname</a>";
   
    $female = $arr["gender"] == "2"; 
     if ($female){ 
$todayactive .= "<img alt=\"Девушка\" src=\"pic/ico_f.gif\">"; 
} 
    $male = $arr["gender"] == "1"; 
     if ($male){ 
$todayactive .= "<img alt=\"Парень\" src=\"pic/ico_m.gif\">"; 
}

    $usersactivetoday++; 
} 

$content .= "<br><center>
<table class=\"main\" cellspacing=\"0\" cellpadding=\"5\" border=\"0\" width=\"100%\"><tr><td class=\"embedded\">"
."<h3>".$usersactivetoday." человек посетили сегодня наш сайт .</h3> <hr>"
."<div align='left'>".$todayactive."</div><hr>"
."</td></tr></table></center>";  




?>