<?php
global $DEFAULTBASEURL;
// Проверяем, определена ли константа BLOCK_FILE
if (!defined('BLOCK_FILE')) {
    // Если константа не определена, перенаправляем на главную страницу
    header("Location: ../index.php");
    exit;
}

// Объявляем глобальные переменные
global $CURUSER, $lang;

// Загружаем языковые настройки для раздела 'rel'
getlang('rel');
$blocktitle = $lang['block_rel'];

[$count, $rows, $page] = homeReleases((int)($_GET['page'] ?? 0));
$pagertop = $pagerbottom = '';
if ($count > 7) {
    [$pagertop, $pagerbottom] = pager(7, $count, basename($_SERVER['PHP_SELF']) . '?', ['page' => $page]);
}
$content = $pagertop;
if (!$rows) {
    $content .= "<p>Пока нет новых раздач.</p>";
} else {
    $content .= '<table cellspacing="0" cellpadding="5" width="100%" id="no_border">';
}
foreach ($rows as $release) {
    $descr = explode("<u><b>Техданные:</b></u>", format_comment($release["descr"]), 2)[0];

    $torname = htmlspecialchars_uni($release["name"]);
    $uprow = isset($release["owner_name"]) ? ("<a href=user/id" . $release["owner"] . ">" . get_user_class_color($release["owner_class"], htmlspecialchars_uni($release["owner_name"])) . "</a>") : "<i>Скоро сделаем и будет видно :)</i>";

    $content .= "<tr><td id=\"no_border\">";
    $content .= "<table width=\"100%\" class=\"main\" id=\"no_border\" cellspacing=\"0\" cellpadding=\"10\">";
    $content .= "<tr><td><a href=\"" . $DEFAULTBASEURL . "/details/id" . $release["id"] . "-" . friendly_title($release['name']) . "\" title=\"Скачать аниме " . $torname . " бесплатно\"><h2>" . $torname . "</h2></a>";


    $img1 = !empty($release["image1"]) ? "<img style='border:0; width:230px;' class='latest-posts' src='" . $DEFAULTBASEURL . "/timthumb.php?src=" . $release["image1"] . "&w=230&zc=1&q=90' alt='" . $torname . "'/>" : "";

    $content .= "<div style=\"margin: 3px 2px; float: left;\">$img1";
    $content .= "<br><br><div id=\"releases\" style=\"border: 1px dashed #ddd;  background: #f7f7f7; margin: 0 0 5px 0; padding: 3px;\">
        <b>" . $lang['uped'] . "</b>$uprow<br>
        <b>" . $lang['size'] . "</b>" . mksize($release["size"]) . "<br>
        <b style='color: #0a0;'>" . $lang['seederz'] . "</b>" . $release["seeders"] . "<br>
        <b style='color: #a00;'>" . $lang['leecherz'] . "</b>" . $release["leechers"] . "<br>
        <b>" . $lang['downloaded'] . "</b>" . $release["times_completed"] . " раз(а)</div></div>";

    $content .= "<div style='margin-left:239px;'>" . $descr . "<br></div>
        <a href=\"" . $DEFAULTBASEURL . "/details/id" . $release["id"] . "-" . friendly_title($release['name']) . "\" alt=\"" . $release["name"] . "\" title=\"Скачать аниме " . $torname . " бесплатно\">скачать аниме</a>";
    $content .= "</td></tr></table>";
    $content .= "</td></tr>";
}

if ($rows) {
    $content .= "</table>";
}
$content .= $pagerbottom;
if (!empty($CURUSER['id'])) {
    require_once ROOT_PATH . "include/cloud_func.php";
    $content .= "<br /><hr />" . cloud('11', '26', true);
}
