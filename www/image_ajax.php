<?php
require_once 'include/bittorrent.php';
dbconn();
loggedinorreturn();
require_once 'include/Wall_Updates.php';

$file = $_FILES['photoimg'] ?? [];
if (($file['error'] ?? null) !== UPLOAD_ERR_OK || !is_string($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
    exit('Please select image..!');
}
if (filesize($file['tmp_name']) >= 1024 * 1024) exit('Image file size max 1 MB');
$info = @getimagesize($file['tmp_name']);
$formats = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_GIF => 'gif', IMAGETYPE_BMP => 'bmp'];
if (!$info || !isset($formats[$info[2]])) exit('Invalid file format.');

$name = bin2hex(random_bytes(16)) . '.' . $formats[$info[2]];
$directory = __DIR__ . '/uploads';
if (!is_dir($directory) && !@mkdir($directory, 0755) && !is_dir($directory)) exit('failed');
if (!move_uploaded_file($file['tmp_name'], $directory . '/' . $name)) exit('failed');
$wall = new Wall_Updates(database());
$id = $wall->uploadImage($CURUSER['id'], $name);
echo "<img src='uploads/$name' class='preview' id='" . (int)$id . "'/>";
