<?php

require_once("include/tracker_files.php");
require_once("include/bittorrent.php");
global $max_torrent_size, $lang, $CURUSER;

ini_set("upload_max_filesize", $max_torrent_size);

function bark($msg) {
    global $lang;
    genbark($msg, $lang['error'] ?? 'Ошибка');
}

dbconn();
loggedinorreturn();
parked();

if (get_user_class() < UC_USER || $CURUSER['upload'] !== 'yes')
    die('Access denied');

foreach (explode(":", "descr:type:name") as $v) {
    if (!isset($_POST[$v]))
        bark("Не заполнены обязательные поля формы ($v)");
}

if (!isset($_FILES["tfile"]))
    bark("Файл не выбран для загрузки");

$name = $_POST['name'] ?? '';
$anonim = $_POST['anonim'] ?? '';
$image1 = $_POST['image1'] ?? '';
$image2 = $_POST['image2'] ?? '';
$image3 = $_POST['image3'] ?? '';
$tags = $_POST['tags'] ?? '';
$owner_name = $CURUSER['username'];
$owner_class = $CURUSER['class'];
$f = $_FILES["tfile"];
$fname = $_FILES['tfile']['name'];

// Транслитерация имени файла
$ru = array("а","б","в","г","д","е","ё","ж","з","и","й","к","л","м","н","о","п","р","с","т","у","ф","х","ц","ч","ш","щ","ъ","ы","ь","э","ю","я","А","Б","В","Г","Д","Е","Ё","Ж","З","И","К","Л","М","Н","О","П","Р","С","Т","У","Ф","Х","Ц","Ч","Ш","Щ","Ъ","Ы","Ь","Э","Ю","Я"," ");
$en = array("a","b","v","g","d","e","e","g","z","i","i","k","l","m","n","o","p","r","s","t","u","f","h","c","ch","sh","sh","","","","e","yu","ya","A","B","V","G","D","E","E","G","Z","I","K","L","M","N","O","P","R","S","T","U","F","H","C","CH","SH","SH","","","","E","YU","YA","_");

$fname = htmlspecialchars(str_replace($ru, $en, $fname));

if (empty($fname))
    bark("Файл не загружен. Пустое имя файла!");

$descr = unesc($_POST["descr"]);
if (!$descr)
    bark("Вы должны ввести описание!");

$catid = (int) $_POST["type"];
if (!is_valid_id($catid))
    bark("Выберите корректную категорию!");

if (!validfilename($fname))
    bark("Неверное имя файла!");
if (!preg_match('/^(.+)\.torrent$/si', $fname, $matches))
    bark("Имя файла должно заканчиваться на .torrent");

$shortfname = $torrent = $matches[1];
if (!empty($name))
    $torrent = unesc($name);

$tmpname = $f["tmp_name"];
if (!is_uploaded_file($tmpname))
    bark("Ошибка при загрузке файла");
if (!filesize($tmpname))
    bark("Файл пустой");

try {
    [$dname,$totallen,$filelist,$type,$infohash,$bytes] = trackerUpload(bdec_file($tmpname,$max_torrent_size));
    if (strlen($bytes) > $max_torrent_size) {
        bark('Слишком большой torrent');
    }
} catch (DomainException $e) {
    bark($e->getMessage());
}

// Анонимная загрузка
if ($anonim === 'yes' && get_user_class() >= UC_UPLOADER) {
    $owner = 0;
    $oname = "Anonim";
} else {
    $owner = $CURUSER['id'];
    $oname = $CURUSER['username'];
}

$torrent = htmlspecialchars(str_replace("_", " ", $torrent));
$added = $last_action = time();

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
try {
    $mysqli->begin_transaction();
    $stmt = $mysqli->prepare("INSERT INTO torrents
        (search_text,filename,owner,owner_name,owner_class,visible,info_hash,name,size,numfiles,type,
        descr,ori_descr,image1,category,save_as,added,last_action,screen1,screen2,screen3,free,modname,tags,modtime)
        VALUES (?,?,?,?,?,'no',?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,0,'',?,NOW())");
    $params = [searchfield("$shortfname $dname $torrent"),$fname,$owner,$owner_name,$owner_class,
        $infohash,$torrent,$totallen,count($filelist),$type,$descr,$descr,$image1,$catid,$dname,
        $added,$last_action,$image1,$image2,$image3,$tags];
    $stmt->bind_param(str_repeat('s',count($params)), ...$params);
    $stmt->execute();
    $id = (int)$mysqli->insert_id;
    trackerPublish($mysqli,$torrent_dir,$id,$bytes,$filelist);
    forgetReleaseBlocks();
} catch (Throwable $e) {
    $mysqli->rollback();
    bark($e->getCode() === 1062 ? 'Этот торрент уже был загружен!' : 'Не удалось сохранить раздачу');
}

if ($owner == 0) {
    write_log("Торрент #$id ($torrent) был загружен анонимно", "5DDB6E", "torrent");
} else {
    $iduser = $CURUSER["id"];
    $addusername = $CURUSER['username'];
    $link_touser = "[url={$DEFAULTBASEURL}/user/id{$iduser}]{$addusername}[/url]";
    write_log("Торрент #$id ($torrent) был загружен пользователем $link_touser", "5DDB6E", "torrent");
}

header("Location: {$DEFAULTBASEURL}/details/id{$id}");
exit;
?>