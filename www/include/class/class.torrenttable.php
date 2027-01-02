<?php
if(!defined('IN_TRACKER'))
  die('Hacking attempt!');


  function torrenttable($res, $variant = "index") {
		global $pic_base_url, $CURUSER, $use_ttl, $ttl_days, $lang, $addtags, $category,
             $DEFAULTBASEURL, $cat_name, $seourl, $redisCache;
        if (!is_array($res)) return 0;
        $mode = $_COOKIE['browsemode'] ?? '';
        $moderator = get_user_class() >= UC_MODERATOR;
print("<tr>\n");
if ($mode === 'thumbs')
{
  $perrow = 4; // Количество картинок в ряду
  print "<script language=\"JavaScript\" src=\"".$DEFAULTBASEURL."/js/overlib.js\" type=\"text/javascript\"></script>";

  $i = 0;
	foreach($res as $row)
  {

    print ("<td style=\"width:134px;border:0;vertical-align:top;\" align=\"center\"><a class=\"readtorrent\" href=\"".$DEFAULTBASEURL."/details/id".$row["id"]."-".friendly_title($row['name'])."\"><img src=\"".$row["image1"]."\" width=\"134px\" height=\"188px\" style=\"border: 1px solid #999;margin-bottom: 5px;\" onmouseover=\"return overlib('<div style=\'padding: 5px; background-color:#FFFFFF;\'><table id=\'thumbs\'><tr style=\'background: #f0f0f0;\'><td colspan=\'2\'><pre>".$row["name"]."</pre></td></tr><td>Категория</td><td>".cat_name($row["category"],true)."</td></tr><tr><td>Загрузил</td><td>" . (isset($row['owner_name']) 
      ? '<b>' . htmlspecialchars($row['owner_name'], ENT_QUOTES) . '</b>' 
      : '<i>(unknown)</i>') . "</td></tr><tr style=\'background: #f0f0f0;\'><td>Добавлен</td><td><pre style=\'font-weight:normal;\'>".gmdate('Y-m-d',$row['added'])."</pre></td></tr><tr><td>Комментариев</td><td>".$row["comments"]."</td></tr><tr style=\'background: #f0f0f0;\'><td>Файлов</td><td>".$row["numfiles"]."</td></tr><tr><td>Размер</td><td>".mksize($row["size"])."</td></tr></table></div>');\" onmouseout=\"return nd();\" alt=\"\" /></a><br /><div align=\"center\"><img src=\"pic/ardown.gif\" title=\"Качают\" /> ".$row['leechers']."  <img src=\"pic/arup.gif\" title=\"Раздают\" /> ".$row['seeders']."  <img src=\"pic/snat.gif\" title=\"Скачан\" /> ".$row['times_completed']."</div></td>");

    $i++;
    if ($i == $perrow)
      {
        print ("</tr><tr>");
        $i = 0;
      }
  }
}
 elseif ($mode === 'full') {
    $descriptions = [];
    foreach ($res as $row) {
        $descriptions['torrent_desc' . $row['id']] = $row['descr'] ?? '';
    }
    $descriptions = $redisCache->rememberMany($descriptions, 'format_comment', 3600);
    foreach ($res as $row) {
        $id = $row['id'];
        $descr = explode('<u><b>Техданные:</b></u>', $descriptions['torrent_desc' . $id], 2)[0];
		$torname = $row["name"];   
        $uprow = (isset($row["owner_name"]) ? ("<a href=".$DEFAULTBASEURL."/user/id" . $row["owner"] . ">" . get_user_class_color($row["owner_class"], htmlspecialchars_uni($row["owner_name"])) . "</a>") : "<i>Скоро сделаем и будет видно :)</i>");   
        
		echo "<tr><td id=\"no_border\">";  
        echo "<table width=\"100%\" class=\"main\" id=\"no_border\" cellspacing=\"0\" cellpadding=\"10\">";  
        echo "<h2><a href=\"details/id".$row["id"]."-".friendly_title($torname)."\" alt=\"".$row["name"]."\" title=\"Скачать аниме ".$row["name"]." бесплатно\">".$torname."</a></h2>";  
		echo "<td>";
		$img1 = '';
        if (!empty($row['image1']))
		$img1 = "<img loading='lazy' style='border:0;' src='".$DEFAULTBASEURL."/timthumb.php?src=".rawurlencode($row["image1"])."&w=230&zc=1&q=90' width='230px' alt='".htmlspecialchars($row['name'], ENT_QUOTES)."'/>";
		
            echo "<div style=\"margin: 3px 5px; float: right;\">$img1";  
        echo "<br><br><div id=\"rows\" style=\"border: 1px dashed #ddd;  background: #f7f7f7; margin: 0 0 5px 0; padding: 3px;\">  
            <b>".$lang['size']."</b>".mksize($row["size"])."<br>  
            <b style='color: #0a0;'>Раздают:</b>".$row["seeders"] ."<br>
            <b style='color: #a00;'>Качают:</b>".$row["leechers"]." <br>
            <b>Скачан:</b>".$row["times_completed"] ."раз(а) 
            </div></div>";
			
        echo "<p align=\"left\"><noindex>".$descr."</noindex><br></p>";  
        echo "</td>";  
        echo "</table>";  
        echo "</td></tr>";  
		
		}
		
}
else
{
?>

<script type="text/javascript" src="<?=$DEFAULTBASEURL?>/js/wz_tooltip.js"></script>
<?php
$oldlink = htmlspecialchars(tableSortQuery());
[$link3, $link4, $link5, $link7, $link8, $link9, $link10] = tableSortDirections();

?>
<td  align="center"><img src="<?=$DEFAULTBASEURL?>/pic/browse/genre.gif" alt="<?=$lang['type'];?>" border="0px"/></td>
<td  align="left" width="50%"><img src="<?=$DEFAULTBASEURL?>/pic/browse/release.gif" alt="<?=$lang['name'];?>" border="0px"/></td>
<?php

if ($variant == "mytorrents")
	print("<td align=\"center\">".$lang['visible']."</td>\n");

?><noindex>
<td align="center"><a href="browse?<?php  print $oldlink; ?>sort=3&type=<?php  print $link3; ?>" class="altlink_white"><img src="<?=$DEFAULTBASEURL?>/pic/browse/comments.gif" alt="<?=$lang['comments'];?>" border="0px" /></a></td>

<td align="center"><a href="browse?<?php  print $oldlink; ?>sort=5&type=<?php  print $link5; ?>" class="altlink_white"><img src="<?=$DEFAULTBASEURL?>/pic/browse/mb.gif" alt="<?=$lang['size'];?>" border="0px" /></a></td>

<td align="center"><a href="browse?<?php  print $oldlink; ?>sort=7&type=<?php  print $link7; ?>" class="altlink_white"><img src="<?=$DEFAULTBASEURL?>/pic/browse/seeders.gif" alt="<?=$lang['seeds'];?>" border="0px" /></a>|
<a href="browse?<?php  print $oldlink; ?>sort=8&type=<?php  print $link8; ?>" class="altlink_white"><img src="<?=$DEFAULTBASEURL?>/pic/browse/leechers.gif" alt="<?=$lang['leechers'];?>" border="0px" /></a></td>
<?php

if ($variant == "index" )
	print("<td  align=\"center\"><a href=\"browse?{$oldlink}sort=9&type={$link9}\" class=\"altlink_white\"><img src=\"".$DEFAULTBASEURL."/pic/browse/upped.gif\" alt=\"".$lang['uploadeder']."\" border=\"0px\" /></a></td>\n");


print("</noindex></tr>\n");

print("<tbody>");
$prevdate = '';
$offset = (int)((($CURUSER['timezone'] ?? 0) + ($CURUSER['dst'] ?? 0)) * 60);
$groupByDate = empty($_GET['sort']) && empty($_GET['d']);
$months = ['Января','Февраля','Марта','Апреля','Мая','Июня','Июля','Августа','Сентября','Октября','Ноября','Декабря'];
$days = ['Воскресенье','Понедельник','Вторник','Среду','Четверг','Пятницу','Субботу'];

foreach ($res as $row) {
    if ($groupByDate) {
        $timestamp = (int)$row['added'] + $offset;
        $date = gmdate('Y-m-d', $timestamp);
        if ($date !== $prevdate) {
            $prevdate = $date;
            $day = $days[gmdate('w', $timestamp)];
            $month = $months[gmdate('n', $timestamp) - 1];
            echo '<tr><td colspan="15" id="no_border"><p align="justify"><b>Торренты за ',
                $day, ' ', gmdate('d', $timestamp), ' ', $month, '</b></p></td></tr>';
        }
    }

if ($row["modded"] == "no" && !$moderator && $row["owner"] != ($CURUSER["id"] ?? 0))
            print "";
        else {
		$id = $row["id"];
		print("<tr>\n");
				print("<td align=\"center\" rowspan=2 width=1% style=\"padding: 0px\">");
		
			print("<a href=\"".$DEFAULTBASEURL."/browse/cat" . $row["category"] . "\">");
			
            echo cat_name($row["category"]);
			
			print("</a>");
		
			
		print("</td>\n");
        $img_tor = empty($row['image1']) ? '' : rawurlencode($row['image1']);
        $dispname = $row['name'];
        $slug = friendly_title($dispname);

                print("<td colspan=\"10\" align=\"left\"><a " .($img_tor ? "onmouseover=\"Tip('<img  src=".$DEFAULTBASEURL."/timthumb.php?src=".$img_tor."&w=230&zc=1&q=90 width=230px>', 300, 600, PADDING, 1, 'red', 'red');\" onmouseout=\"UnTip();\" " : ""). "  href=\"details/");
			        unset($img_tor);  

		print("id$id-$slug");

		print("\"><b>" . htmlspecialchars_uni($dispname) . "</b></a> \n");
					
print("</td></tr><tr>");

		print('<td class="small">');
print('<noindex><font size="1" color="#bc5349"> Тэги: '.addtags($row["tags"],0).'</font></noindex>');
	print("</td>\n");

		if ($variant == "mytorrents") {
			print("<td align=\"center\">");
			if ($row["visible"] == "no")
				print("<font color=\"red\"><b>".$lang['no']."</b></font>");
			else
				print("<font color=\"green\">".$lang['yes']."</font>");
			print("</td>\n");
		}
		
		if (!$row["comments"])
			print("<td align=\"center\">" . $row["comments"] . "</td>\n");
		else {
				print("<td align=\"center\"><b><a href=\"./details/id$id-$slug&amp;page=0\">" . $row["comments"] . "</a></b></td>\n");
		}

		print("<td align=\"center\">" . str_replace(" ", "&nbsp;", mksize($row["size"])) . "</td>\n");

		print("<td align=\"center\">");

		if ($row["seeders"]) {
			if ($variant == "index")
			{
			   if ($row["leechers"]) $ratio = $row["seeders"] / $row["leechers"]; else $ratio = 1;
				print("<b><font color=" .
				  get_slr_color($ratio) . ">" . $row["seeders"] . "</font></b>\n");
			}
			else
				print("<b><span class=\"" . linkcolor($row["seeders"]) . "\">" .
				  $row["seeders"] . "</span></b>\n");
		}
		else
			print("<span class=\"" . linkcolor($row["seeders"]) . "\">" . $row["seeders"] . "</span>");

		print(" | ");

		if ($row["leechers"]) {
			if ($variant == "index")
				print("<b>" .
				   number_format($row["leechers"]) .
				   "</b>\n");
			else
				print("<b><span class=\"" . linkcolor($row["leechers"]) . "\" >" .
				  $row["leechers"] . "</span></b>\n");
		}
		else
			print("0\n");
if ($moderator)
		print("&nbsp;(".$row["times_completed"].")");
		
		print("</td>");
		
		if ($variant == "index")
			print("<td align=\"center\">" . (isset($row["owner_name"]) ? ("<a href=\"./user/id" . $row["owner"] . "\"><b>" . get_user_class_color($row["owner_class"], htmlspecialchars_uni($row["owner_name"])) . "</b></a>") : "<i>(unknown)</i>") . "</td>\n");




	print("</tr>\n");
}
	}
	print("</tbody>");

}
	return count($res);
}
?>