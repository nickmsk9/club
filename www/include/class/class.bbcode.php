<?php
defined('IN_TRACKER') or exit;

function textbbcode($form, $name, $text = ''): void
{
    global $DEFAULTBASEURL;
    static $loaded = false;
    $base = htmlspecialchars($DEFAULTBASEURL, ENT_QUOTES, 'UTF-8');
    $field = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
    $query = http_build_query(['form' => $form, 'text' => $name]);
    if (!$loaded):
        $loaded = true;
?>
<script src="<?= $base ?>/markitup/jquery.markitup.pack.js"></script>
<script src="<?= $base ?>/markitup/sets/bbcode/set.js"></script>
<link rel="stylesheet" href="<?= $base ?>/markitup/skins/simple/style.css">
<link rel="stylesheet" href="<?= $base ?>/markitup/sets/bbcode/style.css">
<script>jQuery.noConflict();</script>
<?php endif; ?>
<textarea name="<?= $field ?>" id="<?= $field ?>" style="width:98%"><?= htmlspecialchars($text ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?></textarea>
<script>
jQuery(function ($) {
    $(document.getElementById(<?= json_encode($name, JSON_HEX_TAG) ?>)).markItUp(mySettings);
});
function winop() {
    window.open(<?= json_encode('moresmiles.php?' . $query) ?>, 'mywin', 'height=500,width=500,resizable=yes,scrollbars=yes');
}
function winop2() {
    window.open(<?= json_encode('moresmiles2.php?' . $query) ?>, 'mywin2', 'height=450,width=550,resizable=yes,scrollbars=yes');
}
</script>
<?php
}
