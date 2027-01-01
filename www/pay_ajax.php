<?php
require_once 'include/bittorrent.php';
dbconn();
loggedinorreturn();
require_once 'pay_conf.php';
if (!$fk_merchant_key) { http_response_code(503); exit; }
if (isset($_GET['prepare_once'])) {
    $order = $_GET['l'] ?? null;
    $amount = $_GET['oa'] ?? null;
    if (!is_string($amount) || !preg_match('/^[0-9]{1,9}(?:\.[0-9]{1,2})?$/D', $amount)
        || (float)$amount <= 0 || !is_string($order)
        || !preg_match('/^' . (int)$CURUSER['id'] . '-[0-9]+$/D', $order)) exit;
    $hash = md5($fk_merchant_id.":".$_GET['oa'].":".$fk_merchant_key.":".$_GET['l']);
    echo $hash;
    exit;
}
?>