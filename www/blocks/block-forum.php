<?php

if (!defined('BLOCK_FILE')) {
header("Location: ../index.php");
exit;
}

$content = "<table width=\"100%\" cellspacing=\"0\" cellpadding=\"5\" class=\"forum-block\"><thead><tr>
    <th style=\"width:70%; text-align:left\">Тема</th>
    <th style=\"width:15%; text-align:center\">Ответов</th>
    <th style=\"width:15%; text-align:center\">Просмотров</th>
</tr></thead><tbody>";

foreach (array_slice(blockTopics(), 0, 10) as $topicarr) {
    $topicid = (int)$topicarr["id"];
    $topic_title = $topicarr["subject"];
    $topic_userid = $topicarr["userid"];
    $topic_views = $topicarr["views"];
    $views = number_format($topic_views);
    $replies = $topicarr['posts_c'];

    $subject = "<a href=\"/forum/view/topic/id$topicid\"><b>" . htmlspecialchars($topic_title) . "</b></a>";
    $subject_forum = "<a href=\"/forum/view/forum/id" . (int)$topicarr["fid"] . "\">" . htmlspecialchars($topicarr["fname"]) . "</a>";
    $content .= "<tr>
        <td style='padding-right: 5px'>$subject -> $subject_forum</td>" .
        "<td align=\"center\">$replies</td>" .
        "<td align=\"center\">$views</td>";
    $content .= "</tr>";
}
$content .= "</tbody></table>";
