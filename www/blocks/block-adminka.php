<?php
if (!defined('BLOCK_FILE') || get_user_class() < UC_MODERATOR) {
    $content = '';
    return;
}

$b = (int)blockRows('pending', 60, "SELECT COUNT(*) AS n FROM torrents WHERE modded='no'")[0]['n'];
$c = $b ? '<b><span style="color: red;">(+' . $b . ')</span></b>' : '';
$content='
<table border="0"><tr>
<td id="no_border">'.(classAllows('admin') ? '<a href="admincp.php">Админка</a>&nbsp;|&nbsp;' : '').'
<a href="ddos.php">Анти DDOS</a>&nbsp;|&nbsp;
<a href="same.php">ОМА</a>&nbsp;|&nbsp;
<a href="bans.php">Баны</a>&nbsp;|&nbsp;
'.(classAllows('mass') ? '<a href="staffmess.php">Массовое ЛС</a>&nbsp;|&nbsp;' : '').'
<a href="redis.php">Redis</a>&nbsp;|&nbsp;
<a href="polloverview.php">Обзор опросов</a>&nbsp;|&nbsp;
<a href="makepoll.php">Опросы</a>&nbsp;|&nbsp
<a href="ipcheck.php">Двойники IP</a>&nbsp;|&nbsp
<a href="podarok.php?c=1">Подарки</a>&nbsp;|&nbsp
<a href="massEmail.php">Массовый e-mail</a>

</td></tr>

<tr>
<td id="no_border"><a href="modded.php">Проверка '.$c.'</a>&nbsp;|&nbsp
<a href="spamko.php">Сообщения</a>&nbsp;|&nbsp;
<a href="news.php">Новости</a>&nbsp;|&nbsp;
<a href="commentslast.php">Комментарии</a>&nbsp;|&nbsp;
<a href="log.php">Журнал</a>&nbsp;|&nbsp;
<a href="users.php">Поиск Юзеров</a>&nbsp;|&nbsp;
<a href="usersearch.php">Поиск Юзеров 2</a>&nbsp;|&nbsp;
<a href="uploaders.php">Аплоудеры</a>&nbsp;|&nbsp;
<a href="server-load.php">CPU Инфо</a>&nbsp;|&nbsp;
<a href="unco.php">Юзеры</a>&nbsp;|&nbsp;
<a href="cheaters.php">Читы</a>
</td>
</tr></table>
';

?>