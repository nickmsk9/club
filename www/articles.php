<?php
require_once("include/bittorrent.php");
dbconn(false);

stdhead("Статьи");
begin_main_frame();

$categoryId = abs((int) ($_GET['category'] ?? 0));
$wherein = $categoryId ? "WHERE FIND_IN_SET($categoryId, categories)" : '';
$addparam = $categoryId ? "category=$categoryId&" : '';
$count = (int) database()->query("SELECT COUNT(*) FROM articles $wherein")->fetch_column();
$cat = [];
foreach (database()->query('SELECT id, name FROM article_categories ORDER BY id') as $item) {
    $cat[$item['id']] = htmlspecialchars($item['name']);
}
$table = '';
$articlesPerPage = 15;



list($pagertop, $pagerbottom, $limit) = pager($articlesPerPage, $count, "articles.php?". $addparam);
$row = sql_query("SELECT a.id, a.name, a.userid,  a.categories, a.added, a.views, u.class, u.username, (SELECT COUNT(id) FROM article_comments WHERE articleid = a.id) as comments FROM articles a LEFT JOIN users u ON u.id = a.userid $wherein ORDER BY added DESC " . $limit) or die(database()->error);
$count = mysqli_num_rows($row);
while($ar = mysqli_fetch_assoc($row))
{
	$category = array();
	$cats = explode(",", $ar["categories"]);
	foreach($cats as $c)
        if (isset($cat[$c]))
		  $category[] = "<a href=\"articles.php?category=".$c."\">" . $cat[$c] . "</a>";

	$user = get_user_class_color($ar["class"], ($ar["username"] ? $ar["username"] : "[аноним]"));
	$added = "(" . get_elapsed_time(sql_timestamp_to_unix_timestamp($ar["added"])) . " назад)";
	$details_v = $ar["views"] ;
	$details_c = $ar["comments"];
	

	$tab = <<<BLOCKHTML
<tr style="background: rgb(245, 248, 250)">
<td colspan="10" align="left">
				<a href="articleDetails.php?article=[ID]" title="[NAME]"><span style="margin-left:5px; font-size:1.3em;">[NAME]</span>
</td></tr>
<tr>
<td align="center"><span style=" font-size:0.9em;">Просмотры: [DETAILS_V]</span></td>
<td align="center"><span style=" font-size:0.9em;">Комментарии:[DETAILS_C]</span></td>
<td align="center"><span style=" font-size:0.9em;">Категори[CAT_END]: [CAT]</span></td>
<td align="center"><span style=" font-size:0.9em;">Добавил(а): <a href="user/id[UID]">[USER]</a></span></td>
<td align="center"><span style=" font-size:0.9em;">[ADDED]</span></td>
</tr>
BLOCKHTML;

	$str = array("[ID]", "[NAME]",  "[CAT_END]", "[CAT]","[DETAILS_V]", "[DETAILS_C]", "[UID]", "[USER]", "[ADDED]");
	$vars = array($ar["id"], htmlspecialchars($ar["name"]),  (count($category) > 1 ? "и" : "я"), (count($category) == 0 ? "---" : implode(", ", $category)),$details_v,$details_c, $ar["userid"], $user,  $added);
	$table .= str_replace($str, $vars, $tab);
	unset($tab, $vars, $cats);
}

$shows = '';
foreach (array_chunk($cat, 3, true) as $row) {
    $shows .= '<tr>';
    foreach ($row as $id => $title) {
        $shows .= "<td align=center><a href='articles.php?category=$id'>$title</a></td>";
    }
    $shows .= '</tr>';
}
$s = '';
if(get_user_class() >= UC_CURATOR )
$s = "<a href=/articleActions.php?action=add>Добавить</a> | <a href=/articleCategory.php>Категории</a>";
print("<div class=\"c_title\">Афиша</div>");

print("<div align=\"center\">".$s."<br> <table width=99%>".$shows."</table></div><br>");
		print ("<tr><td id=no_border><table class=\"embedded\" cellspacing=\"0\" cellpadding=\"3\" width=\"100%\" valign=\"top\" align=\"left\">");
		
		if($count == 0)
{
	print("<tr style=\"background: rgb(245, 248, 250)\"><td colspan=\"10\" align=\"center\">Извините, ничего не найдено.</td></tr>");
} else {
		print ($table);
		}
		print("</table></td></tr><tr><td id=no_border>".$pagerbottom."</td></tr>");

end_main_frame();
stdfoot();
?>