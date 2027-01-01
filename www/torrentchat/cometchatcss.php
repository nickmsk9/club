<?php
require_once __DIR__ . '/config.php';

if (BAR_DISABLED) {
    exit;
}
$stylesheet = $rtl ? 'cometchat_rtl.css' : 'cometchat.css';
$path = __DIR__ . "/themes/$theme/css/$stylesheet";
$modified = filemtime($path);
header('Content-Type: text/css; charset=utf-8');
header('Last-Modified: ' . gmdate('D, d M Y H:i:s', $modified) . ' GMT');
if (isset($_SERVER['HTTP_IF_MODIFIED_SINCE']) && strtotime($_SERVER['HTTP_IF_MODIFIED_SINCE']) >= $modified) {
    http_response_code(304);
    exit;
}
readfile($path);
