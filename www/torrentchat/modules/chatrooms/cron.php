<?php

$sql = ("delete from cometchat_chatrooms where createdby <> 0 and ('".getTimeStamp()."'-lastactivity)>3600");
$query = sql_query($sql);
if (defined('DEV_MODE') && DEV_MODE == '1') { echo database()->error; }
$sql = ("delete from cometchat_chatroommessages where ('".getTimeStamp()."'-sent)>10800");
$query = sql_query($sql);
if (defined('DEV_MODE') && DEV_MODE == '1') { echo database()->error; }
$sql = ("delete from cometchat_chatrooms_users where ('".getTimeStamp()."'-lastactivity)>3600");
$query = sql_query($sql);
if (defined('DEV_MODE') && DEV_MODE == '1') { echo database()->error; }