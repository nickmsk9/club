<?php
require __DIR__ . '/station.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
$radio = radioSettings();
$radio['now'] = time();
if ($radio['mode'] !== 'live') $radio['stream'] = '';
if ($radio['mode'] === 'off') $radio['tracks'] = [];
echo json_encode($radio, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
