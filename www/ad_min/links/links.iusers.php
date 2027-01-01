<?php

if (!defined("ADMIN_FILE")) die("Illegal File Access");
if (get_user_class() < UC_ADMINISTRATOR || !classAllows('users')) return;

BuildMenu("".$admin_file.".php?op=iUsers", "Смена пароля", "password.png");

?>