<?php
if (defined('ADMIN_FILE') && get_user_class() >= UC_ADMINISTRATOR) {
    BuildMenu('admincp.php?op=UserClasses', 'Классы пользователей', 'system.png');
}
