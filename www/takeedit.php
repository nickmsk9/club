<?php
if ($_SERVER['REQUEST_METHOD'] != 'POST') die("Direct access to this file not allowed."); 

require_once("include/tracker_files.php");
require_once("include/bittorrent.php");
global $mcache, $mysqli, $max_torrent_size, $DEFAULTBASEURL, $SITENAME, $CURUSER;

function bark($msg) {
    stderr("Ошибка", $msg);
}

if (!mkglobal("id:name:descr:type"))
    bark("missing form data");

$id = (int)$id;
$type = (int)$type; // <-- ВАЖНО: добавлено!
if (!$id) die();

dbconn();
loggedinorreturn();
parked();

// Используем mysqli
$res = $mysqli->query("SELECT owner, filename, save_as, image1, screen1, screen2, screen3, category FROM torrents WHERE id = " . (int)$id);
if (!$res) bark("Ошибка БД: " . $mysqli->error);
$row = $res->fetch_assoc();
if (!$row) die();

if ($CURUSER["id"] != $row["owner"] && get_user_class() < UC_MODERATOR)
    bark("Вы не владелец!");

$updateset = array();
$fname = $row["filename"];
preg_match('/^(.+)\.torrent$/si', $fname, $matches);
$shortfname = $matches[1] ?? '';
$dname = $row["save_as"];

if (isset($_FILES["tfile"]) && !empty($_FILES["tfile"]["name"])) {
    if ($CURUSER['upload'] !== 'yes') bark('Загрузка запрещена');
    $f = $_FILES["tfile"];
    $fname = $_FILES['tfile']['name'];
$ru = array("а","б","в","г","д","е","ё","ж","з","и","й","к","л","м","н","о","п","р","с","т","у","ф","х","ц","ч","ш","щ","ъ","ы","ь","э","ю","я","А","Б","В","Г","Д","Е","Ё","Ж","З","И","К","Л","М","Н","О","П","Р","С","Т","У","Ф","Х","Ц","Ч","Ш","Щ","Ъ","Ы","Ь","Э","Ю","Я"," ");
$en = array("a","b","v","g","d","e","e","g","z","i","i","k","l","m","n","o","p","r","s","t","u","f","h","c","ch","sh","sh","","","","e","yu","ya","A","B","V","G","D","E","E","G","Z","I","K","L","M","N","O","P","R","S","T","U","F","H","C","CH","SH","SH","","","","E","YU","YA","_");

    $fname = htmlspecialchars(str_replace($ru, $en, $fname));

    if (empty($fname)) bark("Файл не загружен. Пустое имя!");
    if (!validfilename($fname)) bark("Неверное имя!");
    if (!preg_match('/^(.+)\.torrent$/si', $fname, $matches)) bark("Файл не .torrent");

    $tmpname = $f["tmp_name"];
    if (!is_uploaded_file($tmpname)) bark("Не загружен!");
    if (!filesize($tmpname)) bark("Пустой файл!");

    try {
        [$dname,$totallen,$filelist,$kind,$infohash,$bytes] = trackerUpload(bdec_file($tmpname,$max_torrent_size));
        if (strlen($bytes) > $max_torrent_size) {
            bark('Слишком большой torrent');
        }
    } catch (DomainException $e) {
        bark($e->getMessage());
    }
    $updateset[] = "info_hash = " . sqlesc($infohash);
    $updateset[] = "filename = " . sqlesc($fname);
    $updateset[] = "save_as = " . sqlesc($dname);
    $updateset[] = "size = $totallen, numfiles = " . count($filelist) . ", type = '$kind', added = " . time();
}

// Теги
$name = htmlspecialchars($name);
$replace = array(", ", " , ", " ,");
$tags = trim(str_replace($replace, ",", mb_convert_case(unesc($_POST["tags"]), MB_CASE_LOWER, 'UTF-8')));
$oldtags = unesc($_POST["oldtags"]);

$un = array_diff(explode(",", $tags), explode(",", $oldtags));
$un2 = array_diff(explode(",", $oldtags), explode(",", $tags));

$ret = array();
$type_esc = $mysqli->real_escape_string($type);
$res = $mysqli->query("SELECT name FROM tags WHERE category = '$type_esc'") or bark("Ошибка БД: " . $mysqli->error);
while ($row = $res->fetch_assoc())
    $ret[] = $row["name"];

$union = array_intersect($ret, $un);
$ununion = array_diff($un, $ret);

foreach ($union as $tag) {
    $tag_esc = $mysqli->real_escape_string($tag);
    $mysqli->query("UPDATE tags SET howmuch=howmuch+1 WHERE name LIKE CONCAT('%', '" . $tag_esc . "', '%')") or bark("Ошибка БД: " . $mysqli->error);
}
foreach ($un2 as $tag) {
    $tag_esc = $mysqli->real_escape_string($tag);
    $mysqli->query("UPDATE tags SET howmuch=howmuch-1 WHERE name LIKE CONCAT('%', '" . $tag_esc . "', '%')") or bark("Ошибка БД: " . $mysqli->error);
}
foreach ($ununion as $tag) {
    $type_esc = $mysqli->real_escape_string($type);
    $tag_esc = $mysqli->real_escape_string($tag);
    $mysqli->query("INSERT INTO tags (category, name, howmuch) VALUES ('$type_esc', '$tag_esc', 1)") or bark("Ошибка БД: " . $mysqli->error);
}

$descr = unesc($_POST["descr"]);
if (!$descr) bark("Вы должны ввести описание!");

$updateset[] = "name = " . sqlesc($name);
$updateset[] = "tags = " . sqlesc($tags);
$updateset[] = "screen3 = " . sqlesc($_POST['screen3']);
$updateset[] = "screen2 = " . sqlesc($_POST['screen2']);
$updateset[] = "screen1 = " . sqlesc($_POST['screen1']);
$updateset[] = "image1 = " . sqlesc($_POST['image1']);
$updateset[] = "search_text = " . sqlesc(htmlspecialchars("$shortfname $dname"));
$updateset[] = "descr = " . sqlesc($descr);
$updateset[] = "ori_descr = " . sqlesc($descr);
$updateset[] = "category = $type";

if (get_user_class() >= UC_ADMINISTRATOR && !empty($_POST["update"])) {
    $updateset[] = "added = " . sqlesc(time());
}
if (get_user_class() >= UC_ADMINISTRATOR)
    $updateset[] = "banned = '" . (isset($_POST['banned']) && $_POST['banned'] ? 'yes' : 'no') . "'";
$updateset[] = "visible = '" . (!empty($_POST["visible"]) ? "yes" : "no") . "'";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
try {
    $mysqli->begin_transaction();
    $current = $mysqli->query("SELECT info_hash FROM torrents WHERE id=$id FOR UPDATE")->fetch_assoc();
    if (!$current) {
        throw new RuntimeException('Torrent removed');
    }
    if (isset($bytes) && $current['info_hash'] !== $infohash) {
        $mysqli->query("DELETE FROM peers WHERE torrent=$id");
        $mysqli->query("UPDATE snatched SET seeder='no',connectable='no' WHERE torrent=$id");
        $updateset[] = "seeders=0, leechers=0, times_completed=0";
        if (get_user_class() < UC_MODERATOR) {
            $updateset[] = "modded='no'";
        }
    }
    $mysqli->query("UPDATE torrents SET " . join(",", $updateset) . " WHERE id=$id");
    if (isset($bytes)) {
        trackerPublish($mysqli,$torrent_dir,$id,$bytes,$filelist);
    } else {
        $mysqli->commit();
    }
} catch (Throwable $e) {
    $mysqli->rollback();
    bark($e->getCode() === 1062 ? 'Такая раздача уже существует' : 'Не удалось обновить раздачу');
}

$mcache->delete_value('torrent_' . $id);
$mcache->delete_value('torrent_desc' . $id);
forgetReleaseBlocks();

write_log("Торрент '" . htmlspecialchars($name) . "' был отредактирован пользователем " . htmlspecialchars($CURUSER['username']), "f99c57", "torrent");

$returl = "details/id" . htmlspecialchars($id);
if (isset($_POST["returnto"]))
    $returl .= "&returnto=" . urlencode($_POST["returnto"]);

header("Refresh: 0; url=$returl");
exit;
?>