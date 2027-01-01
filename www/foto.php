<?php
ini_set('memory_limit','512M');

require "include/bittorrent.php";
dbconn();
loggedinorreturn();
global $mcache;
require_once __DIR__ . '/include/profile_photo.php';

function bark($text) {
    stdhead("Ошибка");
    stderr("Ошибка", $text);
    stdfoot();
    die();
}

$act = $_GET['act'] ?? '';
if (empty($act)) bark("Не указано действие.");

////////////////////////////////////////////////////////////
// Добавление фотографии
////////////////////////////////////////////////////////////
if ($act == "add") {
    $file = $_FILES['photo'] ?? [];
    $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($error !== UPLOAD_ERR_OK) {
        $messages = [
            UPLOAD_ERR_NO_FILE => 'Выберите фотографию.',
            UPLOAD_ERR_PARTIAL => 'Файл загрузился частично. Повторите загрузку.',
            UPLOAD_ERR_INI_SIZE => 'Сервер отклонил размер файла.',
            UPLOAD_ERR_FORM_SIZE => 'Форма отклонила размер файла.',
        ];
        bark($messages[$error] ?? 'Сервер не смог принять файл.');
    }
    if (!is_uploaded_file($file['tmp_name'])) bark('Файл не получен.');

    $id = (int)$CURUSER['id'];
    $name = bin2hex(random_bytes(16)) . '.jpg';
    $path = __DIR__ . '/photo/' . $name;
    try {
        saveProfilePhoto($file['tmp_name'], $path, $_SERVER['HTTP_HOST']);
    } catch (RuntimeException $error) {
        if (is_file($path)) unlink($path);
        bark($error->getMessage());
    }

    $result = sql_query("SELECT photo FROM users WHERE id=$id");
    $old = mysqli_fetch_assoc($result)['photo'];
    if (!sql_query("UPDATE users SET photo=" . sqlesc($name) . " WHERE id=$id")) {
        unlink($path);
        bark('Не удалось сохранить фотографию в профиле.');
    }
    if ($old && basename($old) === $old) {
        foreach (['/photo/', '/cache/thumbs/'] as $directory) {
            $previous = __DIR__ . $directory . $old;
            if (is_file($previous)) unlink($previous);
        }
    }
    $mcache->delete_value('user_details_' . $id);
    $mcache->delete_value('users_' . $id);
    $mcache->delete_value('photo');
    header("Location: my.php");
    exit();

////////////////////////////////////////////////////////////
// Удаление фотографии
////////////////////////////////////////////////////////////
} elseif ($act == "del") {
    $mcache->delete_value('users_' . $CURUSER['id']);
    $mcache->delete_value('photo');

    $sql = sql_query("SELECT photo FROM users WHERE id=" . sqlesc($CURUSER['id'])) or sqlerr(__FILE__, __LINE__);
    $arr = mysqli_fetch_array($sql);
    if ($arr['photo']) {
        // Delete main photo if it exists
        $photoPath = __DIR__ . '/photo/' . $arr['photo'];
        if (file_exists($photoPath) && is_file($photoPath)) {
            unlink($photoPath);
        }
        // Delete thumbnail if it exists
        $thumbPath = __DIR__ . '/cache/thumbs/' . $arr['photo'];
        if (file_exists($thumbPath) && is_file($thumbPath)) {
            unlink($thumbPath);
        }
        @sql_query("UPDATE users SET photo = '' WHERE id=" . sqlesc($CURUSER['id'])) or sqlerr(__FILE__, __LINE__);
        header("Location: my.php");
        exit();
    } else {
        bark("Произошла ошибка в запросе!");
    }

////////////////////////////////////////////////////////////
// Удаление админом
////////////////////////////////////////////////////////////
} elseif ($act == "deladmin") {
    $id = (int)$_GET["id"];
    $mcache->delete_value('users_' . $id);

    if (get_user_class() < UC_MODERATOR) {
        die('WTF ?');
    }

    $sql = sql_query("SELECT photo FROM users WHERE id=" . sqlesc($id)) or sqlerr(__FILE__, __LINE__);
    $arr = mysqli_fetch_array($sql);
    if ($arr['photo']) {
        // Delete main photo if it exists
        $photoPath = __DIR__ . '/photo/' . $arr['photo'];
        if (file_exists($photoPath) && is_file($photoPath)) {
            unlink($photoPath);
        }
        // Delete thumbnail if it exists
        $thumbPath = __DIR__ . '/cache/thumbs/' . $arr['photo'];
        if (file_exists($thumbPath) && is_file($thumbPath)) {
            unlink($thumbPath);
        }
        @sql_query("UPDATE users SET photo = '' WHERE id=" . sqlesc($id)) or sqlerr(__FILE__, __LINE__);

        if (!empty($_SERVER['HTTP_REFERER'])) {
            header("Location:" . $_SERVER['HTTP_REFERER']);
        } else {
            header("Location: photo.php");
        }
        exit();
    } else {
        bark("Произошла ошибка в запросе!");
    }

} else {
    die('Че нах ???');
}
?>