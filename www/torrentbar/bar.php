<?php
//
// Author: TracKer
// E-Mail: tracker2k@gmail.com
// Version 0.1.7 (Major.Minor.Revision)
// Homepage: http://tracker.ho.com.ua/torrentbar/
//
// Copyright (C) 2006  TracKer
// 
// This program is free software; you can redistribute it and/or
// modify it under the terms of the GNU General Public License
// as published by the Free Software Foundation; either version 2
// of the License, or (at your option) any later version.
// 
// This program is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
// 
// You should have received a copy of the GNU General Public License
// along with this program; if not, write to the Free Software
// Foundation, Inc., 51 Franklin Street, Fifth Floor, Boston, MA  02110-1301, USA.
//
// See doc/copying.txt for details
//
// Original TBDev port: StirolXXX a.k.a Yuna Scatari, Copyright (C) 2006.

declare(strict_types=1);

function barSize(float $bytes): string
{
    foreach (['B', 'KiB', 'MiB', 'GiB', 'TiB', 'PiB', 'EiB'] as $unit) {
        if ($bytes < 1024 || $unit === 'EiB') {
            return round($bytes, $bytes < 10 ? 2 : 1) . ' ' . $unit;
        }
        $bytes /= 1024;
    }
}

function renderBar(float $up, float $down): string
{
    $image = imagecreate(350, 32);
    $background = imagecolorallocate($image, 24, 36, 52);
    $text = imagecolorallocate($image, 241, 247, 252);
    $muted = imagecolorallocate($image, 163, 183, 199);
    $accent = imagecolorallocate($image, 112, 227, 197);
    $divider = imagecolorallocate($image, 58, 76, 93);
    imagefilledrectangle($image, 0, 0, 2, 31, $accent);
    imagestring($image, 2, 10, 4, 'AnimeClub', $text);
    imagestring($image, 1, 10, 18, 'TRACKER', $accent);

    $ratio = $down > 0 ? $up / $down : 0;
    $fields = [
        [80, 'RATIO', $ratio >= 10000 ? sprintf('%.1e', $ratio) : number_format($ratio, 2, '.', '')],
        [161, 'UPLOAD', barSize($up)],
        [255, 'DOWNLOAD', barSize($down)],
    ];
    foreach ($fields as [$x, $label, $value]) {
        imageline($image, $x - 6, 5, $x - 6, 26, $divider);
        imagestring($image, 1, $x, 3, $label, $muted);
        imagestring($image, 3, $x, 13, $value, $text);
    }
    ob_start();
    imagepng($image);
    return ob_get_clean();
}

$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($id === false) {
    http_response_code(400);
    exit;
}

require_once dirname(__DIR__) . '/include/class/class.mcache.php';
$cache = new CACHE();
$key = 'torrentbar:v2:' . $id;
$png = $cache->get_value($key);
if ($png === false) {
    require dirname(__DIR__) . '/include/secrets.php';
    $user = $mysqli->execute_query('SELECT uploaded, downloaded FROM users WHERE id=?', [$id])->fetch_assoc();
    if (!$user) {
        http_response_code(404);
        exit;
    }
    $png = renderBar((float)$user['uploaded'], (float)$user['downloaded']);
    $cache->cache_value($key, $png, 300);
}

$etag = '"' . hash('sha256', $png) . '"';
header('Cache-Control: public, max-age=300');
header('ETag: ' . $etag);
if (in_array($etag, array_map('trim', explode(',', $_SERVER['HTTP_IF_NONE_MATCH'] ?? '')), true)) {
    http_response_code(304);
    exit;
}
header('Content-Type: image/png');
header('Content-Length: ' . strlen($png));
echo $png;
