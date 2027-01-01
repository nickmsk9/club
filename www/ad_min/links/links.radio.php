<?php
if (defined('ADMIN_FILE') && get_user_class() >= UC_ADMINISTRATOR) {
    BuildMenu('admincp.php?op=Radio', 'Аниме Радио', '../../pic/radio.png');
}
