<?php

if (!defined('BLOCK_FILE')) {
header("Location: ../index.php");
exit;
}




/// FIRST WE MAKE THE HEADER (NON-LOOPED) ///
$content = "<table border=\"1\" cellspacing=\"0\" cellpadding=\"5\"><tr>".
"<td width=\"90%\" align=\"center\"><b>Тема</b></td>".
"<td  align=\"center\"><b>Автор</b></td>".
"<td  align=\"center\"><b>Ответов</b></td>".
"<td  align=\"center\"><b>Просмотров</b></td>".
"<td  align=\"center\"><nobr><b>Последнее сообщение</b></nobr></td>".
"</tr>";


foreach (array_slice(blockTopics(), 0, 10) as $row) {
    $author = $row['author'] ? '<a href="/user/id'.$row['userid'].'">'.htmlspecialchars($row['author']).'</a>' : '—';
    $poster = $row['uname'] ? '<a href="/user/id'.$row['uid'].'">'.htmlspecialchars($row['uname']).'</a>' : '—';
    $content .= '<tr><td><a href="/forum/view/topic/id'.$row['id'].'">'.htmlspecialchars($row['subject'] ?? '').'</a></td>'
        . '<td>'.$author.'</td><td>'.max(0, $row['posts_c'] - 1).'</td><td>'.number_format($row['views']).'</td>'
        . '<td>'.$poster.'</td></tr>';
}
$content .= '</table>';
