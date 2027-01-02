<?php
require_once 'include/bittorrent.php';
dbconn();
loggedinorreturn();
require_once 'include/Wall_Updates.php';

$image = $_POST['image'] ?? null;
if (!is_string($image) || strlen($image) > 1500000 || !str_starts_with($image, 'data:image/png;base64,')) {
    http_response_code(400);
    exit;
}
$bytes = base64_decode(substr($image, 22), true);
$info = $bytes ? @getimagesizefromstring($bytes) : false;
if (!$info || $info[2] !== IMAGETYPE_PNG || $info[0] !== 320 || $info[1] !== 240 || !($im = @imagecreatefromstring($bytes))) {
    http_response_code(400);
    exit;
}
$filename = bin2hex(random_bytes(16)) . '.jpg';
$directory = __DIR__ . '/uploads';
if ((!is_dir($directory) && !@mkdir($directory, 0755) && !is_dir($directory))
    || !imagejpeg($im, $directory . '/' . $filename)) {
    http_response_code(500);
    exit;
}
$id = (new Wall_Updates(database()))->uploadImage($CURUSER['id'], $filename);
header('Content-Type: application/json');
echo json_encode(['id' => $id, 'src' => '/uploads/' . $filename]);
