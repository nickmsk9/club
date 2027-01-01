<?php
require_once __DIR__ . '/config.php';

if (BAR_DISABLED) {
    exit;
}
header('Content-Type: application/javascript; charset=utf-8');
header('Cache-Control: private, no-store');
require __DIR__ . '/js/libraries.php';
require __DIR__ . '/js/cometchat.php';

// Загрузка иконок панели
foreach ($trayicon as $icon) {
    if (file_exists(dirname(__FILE__) . DIRECTORY_SEPARATOR . 'extensions' . DIRECTORY_SEPARATOR . $icon['extension'] . DIRECTORY_SEPARATOR . 'init.js')) {
        include dirname(__FILE__) . DIRECTORY_SEPARATOR . 'extensions' . DIRECTORY_SEPARATOR . $icon['extension'] . DIRECTORY_SEPARATOR . 'init.js';
    }
}

// Загрузка плагинов
foreach ($plugins as $plugin) {
    if (file_exists(dirname(__FILE__) . DIRECTORY_SEPARATOR . 'plugins' . DIRECTORY_SEPARATOR . $plugin . DIRECTORY_SEPARATOR . 'init.js')) {
        include dirname(__FILE__) . DIRECTORY_SEPARATOR . 'plugins' . DIRECTORY_SEPARATOR . $plugin . DIRECTORY_SEPARATOR . 'init.js';
    }
}

// Загрузка расширений
foreach ($extensions as $extension) {
    if (file_exists(dirname(__FILE__) . DIRECTORY_SEPARATOR . 'extensions' . DIRECTORY_SEPARATOR . $extension . DIRECTORY_SEPARATOR . 'init.js')) {
        include dirname(__FILE__) . DIRECTORY_SEPARATOR . 'extensions' . DIRECTORY_SEPARATOR . $extension . DIRECTORY_SEPARATOR . 'init.js';
    }
}
?>
if (typeof jqcc !== 'undefined' && typeof jqcc.cometchat === 'function') {
    jqcc(function () { jqcc.cometchat(); });
}
