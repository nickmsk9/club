<?php
if (!defined('BLOCK_FILE')) {
    Header("Location: ../index.php");
    exit;
}

global $lang, $friendly_title;

$res = blockRows('help', 30, "SELECT id, name, seeders, leechers, owner_name FROM torrents
    WHERE modded='yes' AND banned='no' AND leechers > 0 AND leechers >= 4 * seeders
    ORDER BY leechers DESC LIMIT 10");
$content = '<table width="100%" border="1" cellspacing="0" cellpadding="3"><tr><td class="text">';

foreach ($res as $arr) {
    $torrname = $arr['name'];
    if (strlen($torrname) > 155) {
        $torrname = substr($torrname, 0, 155) . "...";
    }
    $content .= "<b><a href=\"details/id" . $arr['id'] . "-" . friendly_title($arr['name']) . "\" alt=\"" . htmlspecialchars($arr['name'], ENT_QUOTES) . "\" title=\"" . htmlspecialchars($arr['name'], ENT_QUOTES) . "\">" . htmlspecialchars($torrname, ENT_QUOTES) . "</a></b>&nbsp;<font color=\"#0099FF\"><b> (Раздают: " . number_format($arr['seeders']) . " Качают: " . number_format($arr['leechers']) . ") by " . htmlspecialchars($arr['owner_name'], ENT_QUOTES) . "</b></font><hr>\n";
}

$content .= "</td></tr></table>";
