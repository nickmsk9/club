<?php

function saveProfilePhoto(string $source, string $destination, string $watermark): void {
    $info = @getimagesize($source);
    $decoders = [
        IMAGETYPE_JPEG => 'imagecreatefromjpeg',
        IMAGETYPE_PNG => 'imagecreatefrompng',
        IMAGETYPE_GIF => 'imagecreatefromgif',
        IMAGETYPE_BMP => 'imagecreatefrombmp',
    ];
    $decode = $decoders[$info[2] ?? 0] ?? null;
    if (!$decode || !($image = @$decode($source))) {
        throw new RuntimeException('Выберите исправный файл JPG, PNG, GIF или BMP.');
    }

    imagepalettetotruecolor($image);
    $x = max(0, imagesx($image) - imagefontwidth(2) * strlen($watermark) - 5);
    $y = max(0, imagesy($image) - imagefontheight(2) - 5);
    imagestring($image, 2, $x, $y, $watermark, imagecolorallocate($image, 255, 255, 255));
    if (!@imagejpeg($image, $destination, 90) || !is_file($destination) || !filesize($destination)) {
        throw new RuntimeException('Не удалось записать фотографию.');
    }
}
