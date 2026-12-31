<?php
if (!defined('BLOCK_FILE')) {
header("Location: ../index.php");
exit;
}

global $lang, $show_news;
getlang('news');

// Определение заголовка блока с учетом прав администратора
$blocktitle = $lang['block_news'];
if (get_user_class() >= UC_ADMINISTRATOR) {
$blocktitle .= "<font class=\"small\"> - [<a class=\"altlink\" href=\"news.php\"><b>{$lang['n_create']}</b></a>]</font>";
}

$content = '';
$allNews = blockNews();

// Формирование контента для последней новости
if (!empty($allNews)) {
    $latest = array_shift($allNews);
    $date = date("d.m.Y", strtotime($latest['added']));
    $subject = htmlspecialchars($latest['subject']);
    $body = format_comment($latest['body']);
    $content .= "<table width=\"100%\" border=\"1\" cellspacing=\"0\" cellpadding=\"10\"><tr><td class=\"text\" id=\"no_border\">\n";
    $content .= "<span>{$date} - <b>{$subject}</b></span>\n"
        . "<span id=\"ss{$latest['id']}\" style=\"display: block;\">{$body}</span>"
        . "<br /><hr />";
    $content .= "</td></tr></table>\n";
} else {
    $content .= "<p>Новостей пока нет.</p>\n";
}

// Формирование контента для списка оставшихся новостей
if (!empty($allNews)) {
    $content .= "<table width=\"100%\" border=\"1\" cellspacing=\"0\" cellpadding=\"10\"><tr><td class=\"text\" id=\"no_border\">\n";
    foreach ($allNews as $news) {
        $nid = (int)$news['id'];
        $subject = htmlspecialchars($news['subject']);
        $added = htmlspecialchars($news['added']);
        $content .= "<a class=\"news_show\" href=\"/news_view.php?newsid={$nid}\" title=\"{$subject}\">{$subject}</a>"
            . " - <i>{$added}</i><hr>\n";
    }
    $content .= "</td></tr></table>\n";
}
