<?php
if(!defined('IN_TRACKER') && !defined('IN_ANNOUNCE'))
  die("Hacking attempt!");

function htmlspecialchars_uni($text): string
{
    return htmlspecialchars((string) $text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

define('TIMENOW', time());
$DEFAULTBASEURL = (($_SERVER['SERVER_PORT'] ?? 80) == 443 ? 'https://' : 'http://') . htmlspecialchars_uni($_SERVER['HTTP_HOST'] ?? 'localhost');
$BASEURL = $DEFAULTBASEURL;
$announce_urls = ["$DEFAULTBASEURL/announce.php"];

// DEFINE TRACKER GROUPS
define ("UC_USER",0);
define ("UC_POWER_USER",10);
define ("UC_SPOWER",15);
define ("UC_VIP_P", 19);
define ("UC_VIP", 20);
define ("UC_UPLOADER",30);
define ("UC_CURATOR",35);
define ("UC_MODERATOR",50);
define ("UC_ADMINISTRATOR",60);
define ("UC_SYSOP",70);
