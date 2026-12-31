<?php
# IMPORTANT: Do not edit below unless you know what you are doing!
if (!defined('IN_TRACKER'))
    die('Hacking attempt!');

require_once __DIR__ . '/block_data.php';

function render_blocks($side, $blockfile, $blocktitle, $content, $bid, $bposition, $allow_hide = false) {
    global $showbanners, $allow_block_hide;
    global $foot;

    if ($blockfile !== '') {
        $file = ROOT_PATH . 'blocks/' . $blockfile;
        if (!preg_match('/^block-[a-zA-Z0-9_-]+\.php$/D', $blockfile) || !is_file($file)) {
            return null;
        }
        if (!defined('BLOCK_FILE')) {
            define('BLOCK_FILE', 1);
        }
        if (in_array($blockfile, ['block-menu.php', 'block-banner.php', 'block-vkontakte.php'], true)) {
            $content = blockCached('html:' . $blockfile . ':' . filemtime($file), 3600, static function () use ($file) {
                require $file;
                return $content;
            });
        } else {
            require $file;
        }
    }

    switch ($side) {
        case 'b':
            $showbanners = $content;
            return null;

        case 'f':
            $foot = $content;
            return null;

        case 'n':
            echo $content;
            return null;

        case 'p':
            return $content;

        case 'o':
            return "$blocktitle - $content";
    }

    if ($allow_block_hide && ($allow_hide || get_user_class() >= UC_ADMINISTRATOR)) {
        $bid = (int)$bid;
        $hidden = in_array($bid, hiddenBlockIds(), true);
        $cookie = blockCookieName();
        $display = $hidden ? 'none' : 'block';
        $picture = $hidden ? 'plus' : 'minus';
        $alt = $hidden ? 'Показать' : 'Скрыть';
        $blocktitle .= '<span style="cursor: pointer;" onclick="block_switch(' . $bid . ')">&nbsp;<img src="/pic/' . $picture . '.gif" id="picb' . $bid . '" data-block-cookie="' . $cookie . '" title="' . $alt . '" alt="' . $alt . '"></span>';
        $content = '<span id="sb' . $bid . '" style="display: ' . $display . ';">' . $content . '</span>';
    }

    themesidebox($blocktitle, $content, $bposition, $blockfile, $bid);
    return null;
}

function themesidebox($title, $content, $pos, $blockfile = '', $bid = 0)
{
    global $ss_uri;
    static $templates = [];
    $directory = ROOT_PATH . "themes/$ss_uri/html/";
    $name = $blockfile ? basename($blockfile, '.php') : 'block-' . (int)$bid;
    if (in_array($pos, ['s', 'o'], true)) {
        $name = 'fly-' . $name;
    }
    $layout = ['l'=>'left', 'r'=>'right', 'c'=>'center', 'd'=>'down', 's'=>'fly', 'o'=>'fly'];
    $candidates = [$name, 'block-' . ($layout[$pos] ?? 'all'), 'block-all'];
    $html = '<fieldset><legend>$title</legend>$content</fieldset>';
    foreach ($candidates as $candidate) {
        $path = $directory . $candidate . '.html';
        if (is_file($path)) {
            $key = "template:$ss_uri:$candidate:" . filemtime($path);
            $html = $templates[$key] ??= blockCached($key, 3600,
                static fn() => file_get_contents($path));
            break;
        }
    }
    $output = strtr($html, ['$title' => $title, '$content' => $content, '$ss_uri' => $ss_uri]);
    if ($pos === 'o') {
        return $output;
    }
    echo $output;
}

$orbital_blocks = [];

function activeBlocks(): array
{
    return blockRows('layout', 300, 'SELECT * FROM orbital_blocks WHERE active = 1 ORDER BY weight, bid');
}

function canViewBlock(array $block): bool
{
    global $CURUSER;
    if (!empty($block['expire']) && (int)$block['expire'] <= time()) {
        return false;
    }
    return match ((int)$block['view']) {
        0 => true,
        1 => !empty($CURUSER['id']),
        2 => get_user_class() >= UC_MODERATOR,
        3 => empty($CURUSER['id']),
        default => false,
    };
}

function show_blocks($position)
{
    global $use_blocks, $already_used, $orbital_blocks;
    if (!$use_blocks) {
        return;
    }
    if (!$already_used) {
        $orbital_blocks = activeBlocks();
        $already_used = true;
    }
    $module = basename($_SERVER['PHP_SELF'], '.php');
    foreach ($orbital_blocks as $block) {
        if ($position !== $block['bposition'] || !canViewBlock($block)) {
            continue;
        }
        $pages = explode(',', $block['which']);
        if (!in_array($module, $pages, true) && !in_array('all', $pages, true)
            && !($module === 'index' && array_intersect(['ihome', 'home'], $pages))) {
            continue;
        }
        render_blocks('left', $block['blockfile'], $block['title'], $block['content'],
            $block['bid'], $position, $block['allow_hide'] === 'yes');
    }
}
