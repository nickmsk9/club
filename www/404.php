<?php
require_once __DIR__ . '/include/bittorrent.php';
dbconn();
if (str_contains($_SERVER['REQUEST_URI'] ?? '', 'admin')) {
    logRequestEvent('Unknown admin URL');
}
header("HTTP/1.0 404 Not Found"); 
stdhead("Страница не найдена!");
begin_main_frame();
?>
<base href="http://<?php echo $_SERVER['HTTP_HOST']; ?>/" />

<center><h1>Ошибка 404 !</h1>
<div style="font-weight:bold;display:block;padding:10px;margin:10px;font-size:15px;">К сожалению, запрошенная Вами страница не найдена.
</div>
<p style="text-align: center;"><font color="black"><font>•</font><font>█▓██▓██.<br/>.████▓▓▓▓▓▓██████<br/>.██▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓██<br/>.██▓▓▓▓▓▓▓▓██▓▓▓▓▓▓▓▓▓▓██<br/>██▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓██<br/>██▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓██<br/>█▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓█▓█<br/>█▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓█▓▓▓▓▓▓▓▓▓▓▓▓▓█<br/>█▓▓▓▓▓▓▓▓▓▓▓▓▓████▓▓▓▓▓▓▓▓▓▓▓▓▓█<br/>█▓▓▓▓▓▓▓▓▓▓▓▓██▒█▓▓▓▓▓▓▓▓▓▓▓█▓▓▓█<br/>█▓▓▓▓▓▓▓▓▓▓██████▓▓▓▓▓▓▓████▓▓▓▓█<br/>█▓▓▓▓▓▓▓▓▓███████▓▓▓▓▓▓██▒▒█▓▓▓▓█<br/>█▓▓▓▓▓▓▓▓█████▒█▓▓▓▓▓██████▓▓▓█<br/>██▓▓▓▓▓▓▓█▒▒▒▒▒█▓▓▓▓██████▓▓▓█<br/>██▓▓▓▓▓▓█▒▒▒▒█▓▓▓▓███▒█▓▓▓▓█<br/>█▓▓▓▓▓▓█▒▒▒█▓▓▓▓▓█▒▒▒█▓▓▓█<br/>█▓▓▓▓▓▓████▓▓▓▓▓▓█▒▒█▓▓██<br/>██▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓███▓▓▓█<br/>███▓▓▓▓▓▓▓█████▓▓▓▓▓▓█<br/>███▓▓▓▓▓██▓▓▓▓▓▓▓██<br/>██▓▓▓▓▓██████▓<br/>██▓▓▓▓▓▓██▓█<br/>████▓▓▓▓▓▓▓▓█▓█<br/>█▓▓██▓▓▓▓▓█▓▓▓█<br/>.,██████▓█▓▓▓▓▓▓▓█▓▓█▓<br/>██▓▓▓████▓█▓▓▓▓▓▓█▓▓▓███████<br/>██▓▓▓▓▓▓████▓▓▓▓▓█▓██▓▓▓▓▓▓█<br/>█▓▓▓▓▓▓▓▓▓▓████████▓▓▓▓▓▓▓▓▓█<br/>██▓▓▓▓▓▓▓▓▓█▒▒▒█▓▓▓▓▓▓▓▓▓▓█<br/>███████████▒▒▒███████████</font></font></p>
<div style="font-weight:bold;display:block;padding:10px;margin:10px;font-size:15px;"><a href="javascript:history.go(-1);" style="color:blue;text-decoration:none;">Назад</a></div>
</center>
<?php
end_main_frame();
stdfoot();

?>