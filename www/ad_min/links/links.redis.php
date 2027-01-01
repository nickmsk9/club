<?php
if (defined('ADMIN_FILE') && get_user_class() >= UC_ADMINISTRATOR) {
    BuildMenu('admincp.php?op=Redis', 'Кэш Redis и сессии', 'system.png');
}
