<?php
if (!defined('BLOCK_FILE')) {
    header("Location: ../index.php");
    exit;
}
global $CURUSER, $lang;
$content = '';
getlang('online');
$blocktitle = $lang['block_online'];

$guests_count = blockGuestCount();
$guests_online = number_format($guests_count);
$cutoff = get_date_time(time() - 900);
$result = blockRows('online', 15, "SELECT id, username, class, warned, gender, enabled, parked, donor, hiden, last_access
    FROM users WHERE last_access >= " . sqlesc($cutoff) . " ORDER BY class DESC, username");

$friend = array();
if ($CURUSER) {
    $userId = (int)$CURUSER['id'];
    $friends = blockRows("friends:$userId", 60, "SELECT friendid FROM friends WHERE userid=$userId AND status='yes'");
    $friend = array_flip(array_column($friends, 'friendid'));
}

$total = 0;
$title_who = [];
foreach ($result as $arr) {
    if ($arr['last_access'] < $cutoff) {
        continue;
    }
    ++$total;
    if ($arr['hiden'] !== 'no') {
        continue;
    }
    $uid = (int)$arr['id'];
    $label = get_user_class_color($arr['class'], htmlspecialchars_uni($arr['username'])) . get_user_icons($arr);
    if (isset($friend[$uid])) {
        $label = '<span style="background-color:#e4fcfc;">' . $label . '</span>';
    }
    $title_who[] = '<a href="/user/id' . $uid . '" class="online">' . $label . '</a>';
}

if ($title_who || !$total) {
    $summary = $total ? implode(", ", $title_who) : $lang['no_online_users'];
    $content .= '<table border="0" width="100%"><tr valign="middle"><td align="left" class="embedded">'
        . $summary . '<hr></td></tr></table>';
}
$totalu = $total + $guests_count;

$content .= "<table border=\"0\" width=\"100%\"><tr><td align=\"left\" class=\"embedded\">\n";
$content .= "<span class=\"stats-class-users\">{$lang['class_users']}: {$total}</span>&nbsp;|&nbsp;\n";
$content .= "<span class=\"stats-guests\">{$lang['guests']}: {$guests_online}</span>&nbsp;|&nbsp;\n";
$content .= "<span class=\"stats-total\">{$lang['total']}: {$totalu}</span></td></tr></table>\n";

?>
