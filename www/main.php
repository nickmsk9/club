<?php
require_once "include/bittorrent.php";
dbconn();
$ss_uri = current_theme();
require_once "themes/$ss_uri/template.php";
header("Content-Type: text/html; charset=UTF-8");
header("Cache-Control: private, no-store");
if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'XMLHttpRequest' || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(403);
    exit;
}
$act = $_POST['act'] ?? '';
if (in_array($act, ['stats', 'last24'], true) && get_user_class() < UC_UPLOADER) {
    http_response_code(403);
    exit;
}
echo '<link rel="stylesheet" href="/css/main.css">';
if ($act === 'reliases') {
    getlang('rel');
echo"<table cellspacing=\"0\" cellpadding=\"5\" width=\"100%\" id=\"no_border\">";
    [, $releases] = homeReleases();
    if (!$releases) {
        echo "<tr><td>Пока нет новых раздач.</td></tr>";
    }
    foreach (array_slice($releases, 0, 5) as $release) {
        $img1 = "";

                $torname = $release["name"];
        $descr=$release["descr"];
        $uprow = (isset($release["owner_name"]) ? ("<a href=user/id" . $release["owner"] . ">" . htmlspecialchars($release["owner_name"]) . "</a>") : "<i>Скоро сделаем и будет видно :)</i>");
      //  if (strlen($descr) > 1500)
        //    $descr = substr($descr, 0, 1500)."...";
        echo"<tr><td id=\"no_border\">";
        echo"<table width=\"100%\" class=\"main\" id=\"no_border\" cellspacing=\"0\" cellpadding=\"5\">";
        echo"<tr>";
        echo"<td class=\"colhead\" colspan=\"2\" align=center><p align=left>";
                ////////////////////////////////////////////////////////////////////////////////
        echo"<h2>".$torname."</h2>";
        echo"</td>";
        echo"</tr>";

                  if ($release["image1"] != "")
                    $img1 = "<img style='border:0;' src='".$DEFAULTBASEURL."/timthumb.php?src=".$release["image1"]."&w=230&zc=1&q=90' width='230px' alt='".$release['name']."'/>";
        echo"<tr valign=\"top\"><td align=\"center\" width=\"230\">";
            echo"$img1";
        echo"</td>";
        echo"<td><p align=\"left\">
            ".format_comment($descr)." <br>
            <br><div id=\"releases\" style=\"border: 1px dashed #ddd;  background: #f7f7f7; margin: 0 0 5px 0; padding: 3px;\">
            <b>".$lang['uped']."</b>$uprow<br>
            <b>".$lang['size']."</b>".mksize($release["size"])."<br>
            <b style='color: #0a0;'>".$lang['seederz']."</b>".$release["seeders"] ."<br>
            <b style='color: #a00;'>".$lang['leecherz']."</b>".$release["leechers"]." <br>
            <b>".$lang['downloaded']."</b>".$release["times_completed"] ."раз(а)
            </div>
            <br>
            </p><p align=\"right\"> ";

		echo"[<a href=\"details/id".$release["id"]."&tocomm=1\"><b>".$lang['comment']."</b><b>".$release["comments"]."</b></a>] [<a href=\"download.php?id=".$release["id"]."&name=".$release["filename"]."\" alt=\"".$release["name"]."\" title=\"".$release["name"]."\"><b>".($lang['download'] ?? 'Скачать')."</b></a>]";

		echo"[<a href=\"details/id".$release["id"]."\" alt=\"".$release["name"]."\" title=\"".$release["name"]."\"><b>".$lang['readfull']."</b></a>]</p></td>";
        echo"</tr>";
        echo"</table>";
        echo"</td></tr>";
    }
    echo "</table>";
} elseif ($act === 'stats' || $act === 'last24') {
    echo render_blocks('p', "block-$act.php", '', '', 0, 'd');
} elseif ($act === 'news') {
    echo '<table width="100%" cellspacing="0" cellpadding="10"><tr><td class="text">';
    show_news();
    echo '</td></tr></table>';
} elseif ($act === 'topten') {
    $rows = blockRows('topten', 60, "SELECT id, name, seeders, leechers FROM torrents
        WHERE banned='no' AND modded='yes' AND leechers>0
        ORDER BY seeders + leechers DESC, seeders DESC, added ASC LIMIT 10");
    echo '<table class="main" width="100%"><tr><th>Место</th><th>Название</th><th>Раздающих</th><th>Качающих</th></tr>';
    foreach ($rows as $i => $row) {
        echo '<tr><td>'.($i + 1).'</td><td><a href="/details/id'.$row['id'].'">'.htmlspecialchars($row['name']).'</a></td>'
            .'<td>'.$row['seeders'].'</td><td>'.$row['leechers'].'</td></tr>';
    }
    echo '</table>';
} elseif ($act === 'forum') {
    $content = "";
    /// FIRST WE MAKE THE HEADER (NON-LOOPED) ///
    $content .= "<table border=\"0\" cellspacing=\"0\" cellpadding=\"5\" align=\"center\" width=\"100%\">
            <tbody>	<tr>".
    "<td width=\"100%\" align=\"center\"><b>Тема</b></td>".
    "<td  align=\"center\"><b>Ответов</b></td>".
    "<td  align=\"center\"><b>Просмотров</b></td>".
    "<td  align=\"center\"><b>Посл.&nbsp;Сообщение</b></td>".
    "</tr>";
    foreach (blockTopics() as $topicarr) {
        $topicid = $topicarr["id"];
        $topic_title = $topicarr["subject"];
        $topic_userid = $topicarr["userid"];
        $topic_views = $topicarr["views"];
        $views = number_format($topic_views);
        $replies = $topicarr['posts_c'];
        $userid = $topicarr['uid'];
        $username = $topicarr['uname'];
        $userclass = $topicarr['uclass'];

        $subject = "<a href=\"/forum/view/topic/id$topicid\"><b>" . htmlspecialchars($topicarr['subject'] ?? '') . "</b></a>";
        $subject_forum = "<a href=\"/forum/view/forum/id{$topicarr["fid"]}\">{$topicarr["fname"]}</a>";
        $content .= "<tr>
<td style='padding-right: 5px'>$subject -> $subject_forum</td>".
"<td align=\"center\">$replies</td>".
"<td align=\"center\">$views</td>".
"<td align=\"center\">".($username ? get_user_class_color($userclass,htmlspecialchars_uni($username)) : '—')."</td>";
        $content .= "</tr>";
    }
    $content .= "</tbody></table>";
    echo $content;
 } elseif ($act === 'topusers') {
    $fields = 'u.id, u.username, u.class, u.warned, u.gender, u.enabled, u.parked, u.donor';
    $tops = [
        'uploads' => ['Раздающие', 'Раздал', "SELECT $fields, u.uploaded AS score FROM users u ORDER BY score DESC LIMIT 10"],
        'thanks' => ['Благодарности', 'Спасибок', "SELECT $fields, COUNT(*) AS score FROM users u
            JOIN thanks t ON t.touserid=u.id GROUP BY u.id ORDER BY score DESC LIMIT 10"],
        'owners' => ['Аплоадеры', 'Торрентов', "SELECT $fields, COUNT(*) AS score FROM users u
            JOIN torrents t ON t.owner=u.id WHERE t.modded='yes' AND t.banned='no' GROUP BY u.id ORDER BY score DESC LIMIT 10"],
    ];
    echo '<table class="main" width="100%"><tr>';
    foreach ($tops as $key => [$title, $unit, $sql]) {
        echo "<td valign='top'><table class='main' width='100%'><tr><th colspan='2'>$title</th></tr>"
            ."<tr><th>Имя</th><th>$unit</th></tr>";
        foreach (blockRows("top:$key", 120, $sql) as $user) {
            $name = get_user_class_color($user['class'], htmlspecialchars_uni($user['username'])) . get_user_icons($user);
            $score = $key === 'uploads' ? mksize($user['score']) : $user['score'];
            echo '<tr><td><a href="/user/id'.$user['id'].'">'.$name.'</a></td><td>'.$score.'</td></tr>';
        }
        echo '</table></td>';
    }
    echo '</tr></table>';
} else {
    http_response_code(400);
}
