<?php

require "include/bittorrent.php";
dbconn(false);
loggedinorreturn();

if (!classAllows('mass')) stderr($lang['error'], $lang['access_denied']);


stdhead("Общее сообщение", false);
begin_main_frame();
?>
<table class=main width=100% border=0 cellspacing=0 cellpadding=0>
<tr><td class=embedded>
<div align=center>
<form method=post id=messages name=messages action=takestaffmess.php>
<?php $_SESSION['mass_token'] ??= bin2hex(random_bytes(32)); ?>
<input type="hidden" name="token" value="<?= $_SESSION['mass_token'] ?>">
<?php
$body = '';
if (!empty($_GET["returnto"]) || !empty($_SERVER["HTTP_REFERER"]))
{
?>
<input type="hidden" name="returnto" value="<?= htmlspecialchars(!empty($_GET["returnto"]) ? $_GET["returnto"] : $_SERVER["HTTP_REFERER"]) ?>">
<?php
}
?>
<table cellspacing=0 cellpadding=5>
<tr><td class="colhead" colspan="2">Общее сообщение всем членам администрации и пользователям</td></tr>
<tr>
<td>Кому отправлять:<br />
  <div style="display: flex; flex-wrap: wrap; gap: 6px 16px">
    <?php foreach (trackerClasses() as $class => $definition): ?>
      <label><input type="checkbox" name="clases[]" value="<?= $class ?>"> <?= htmlspecialchars($definition['name']) ?></label>
    <?php endforeach; ?>
  </div>
  </td>
</tr>
<TD colspan="2">Тема:
   <INPUT name="subject" type="text" size="70"></TD>
</TR>
<tr><td align="center">
<?php textbbcode("messages","msg",$body);?>
<!--<textarea name=msg cols=80 rows=15><?=$body?></textarea>-->
</td></tr>
<tr>
<td colspan=2><div align="center"><b>Отправитель:&nbsp;&nbsp;</b>
<?=$CURUSER['username']?>
<input name="sender" type="radio" value="self" checked>
&nbsp; Система
<input name="sender" type="radio" value="system">
</div></td></tr>
<tr><td colspan=2 align=center><input type=submit value="Отправить" class=btn></td></tr>
</table>
<?php $receiver = $receiver ?? 0; ?>
<input type=hidden name=receiver value=<?=$receiver?>>
</form>

 </div></td></tr></table>
<?php
end_main_frame();
stdfoot();
?>