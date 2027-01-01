<?php

$op = (!isset($_REQUEST['op'])) ? "Main" : $_REQUEST['op'];

foreach (array_merge($_GET, $_POST) as $key => $value) {
    if (!array_key_exists($key, $GLOBALS) && !str_starts_with($key, '_')) {
        $GLOBALS[$key] = $value;
    }
}

require_once($rootpath . 'ad_min/functions.php');

?>