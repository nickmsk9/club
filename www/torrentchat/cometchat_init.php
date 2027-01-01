<?php

include_once(dirname(__FILE__) . DIRECTORY_SEPARATOR . "config.php");

include_once(dirname(__FILE__) . DIRECTORY_SEPARATOR . "cometchat_guests.php");
include_once(dirname(__FILE__) . DIRECTORY_SEPARATOR . "cometchat_shared.php");


if (USE_COMET == 1) {
    include_once(dirname(__FILE__) . '/transports/' . TRANSPORT . '/config.php');
    include_once(dirname(__FILE__) . '/transports/' . TRANSPORT . '/comet.php');
}

$_REQUEST['basedata'] ??= 'null';
$dbh = database();

$_SESSION['guestMode'] = 0;
$userid = getUserID();

if ($guestsMode && $userid == 0) {
    $userid = getGuestID($userid);
}

if (empty($_SESSION['cometchat']['timedifference'])) {
    $_SESSION['cometchat']['timedifference'] = 0;
}